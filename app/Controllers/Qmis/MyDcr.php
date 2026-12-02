<?php

namespace App\Controllers\Qmis;

use App\Controllers\BaseController;
use App\Models\Qmis\MyDcrModel;

// QMIS - Document Change Requests: everyone signed in files and follows their own; DCR View
// (64001) lists everyone's, DCR Approve (64005) decides them, which writes them into the
// registers (MyManualModel's tables).
class MyDcr extends BaseController
{
    public function __construct()
	{
		$this->request = \Config\Services::request();
        $this->mydcr = model('App\Models\Qmis\MyDcrModel');
        $this->session = session();
        $this->db = \Config\Database::connect();
        $this->cuser = $this->session->get('__xsys_myuserzicas__');
	}

    public function index() {

        $meaction = $this->request->getPostGet('meaction');

        switch ($meaction) {
            case 'MAIN':
                return view('qmis/dcr/dcr-main', [
                    'rows' => $this->mydcr->dcr_list(),
                    'lookups' => $this->mydcr->lookups(),
                    'staff' => MyDcrModel::is_staff(),
                    'approver' => MyDcrModel::can_approve(),
                    'open' => (int) $this->request->getGet('recid'),
                    // "Request a change" from a register document
                    'revise' => ['type' => strtolower((string) $this->request->getGet('type')), 'recid' => (int) $this->request->getGet('revise')],
                ]);

            // one request (JSON); opening it is "seen"
            case 'MAIN-LOAD':
                $r = $this->mydcr->dcr_load((int) $this->request->getGet('recid'));
                return $r === null
                    ? $this->response->setStatusCode(404)->setJSON(['error' => 'Request not found.'])
                    : $this->response->setJSON($r);

            // a register document to request a revision of (JSON)
            case 'DOC-LOAD':
                $d = $this->mydcr->doc_for_revision(strtolower((string) $this->request->getGet('type')), (int) $this->request->getGet('recid'));
                return $d === null
                    ? $this->response->setStatusCode(404)->setJSON(['error' => 'Document not found.'])
                    : $this->response->setJSON($d);

            case 'MAIN-SAVE':
                $this->mydcr->dcr_save();
                return redirect()->to(site_url('qmis/mydcr?meaction=MAIN'));

            case 'MAIN-APPROVE':
            case 'MAIN-DISAPPROVE':
                $this->mydcr->dcr_decide($meaction === 'MAIN-APPROVE');
                return redirect()->to(site_url('qmis/mydcr?meaction=MAIN'));

            case 'MAIN-DELETE':
                $this->mydcr->dcr_delete();
                return redirect()->to(site_url('qmis/mydcr?meaction=MAIN'));

            case 'FILE-REMOVE':
                $out = $this->mydcr->file_remove();
                return $this->response->setStatusCode($out['code'])->setJSON($out['body']);

            case 'COMMENT-ADD':
                $out = $this->mydcr->comment_add();
                return $this->response->setStatusCode($out['code'])->setJSON($out['body']);

            case 'FILE':
                $file = $this->mydcr->file($this->request->getGet('id'));
                if ($file === null) {
                    return $this->response->setStatusCode(404)->setBody('File not found.');
                }
                $ascii = preg_replace('/[^\x20-\x7E]|["\\\\]/', '_', $file['orig_name']);
                return $this->response
                    ->setHeader('Content-Type', $file['mime_type'])
                    ->setHeader('Content-Disposition', ($this->request->getGet('dl') ? 'attachment' : 'inline') . '; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($file['orig_name']))
                    ->setHeader('X-Content-Type-Options', 'nosniff')
                    ->setHeader('Cache-Control', 'private, max-age=86400')
                    ->setBody(file_get_contents($file['path']));

            default:
                return redirect()->to(site_url('qmis/mydcr?meaction=MAIN'));
        }
    }
}
