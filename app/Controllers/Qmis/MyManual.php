<?php

namespace App\Controllers\Qmis;

use App\Controllers\BaseController;
use App\Models\Qmis\MyManualModel;

// QMIS - the manuals (?type=qm: Quality Manual). Everyone signed in reads them; the
// manual's access codes (family 55 for the Quality Manual) control them.
class MyManual extends BaseController
{
    public function __construct()
	{
		$this->request = \Config\Services::request();
        $this->mymanual = model('App\Models\Qmis\MyManualModel');
        $this->session = session();
        $this->db = \Config\Database::connect();
        $this->cuser = $this->session->get('__xsys_myuserzicas__');
	}

    public function index() {

        $meaction = $this->request->getPostGet('meaction');
        $type = strtolower((string) $this->request->getPostGet('type'));
        $def = MyManualModel::type($type);
        if ($def === null) {
            // an unknown or not-yet-built manual: the Quality Manual
            return redirect()->to(site_url('qmis/mymanual?meaction=MAIN&type=qm'));
        }

        switch ($meaction) {
            case 'MAIN':
                return view('qmis/manual/manual-main', [
                    'type' => $type,
                    'def' => $def,
                    'rows' => $this->mymanual->doc_list($type),
                    'lookups' => $this->mymanual->lookups($type),
                    'perms' => MyManualModel::perms($type),
                    'open' => (int) $this->request->getGet('recid'),
                ]);

            // one document with its revisions and who has seen it (JSON); opening it is "seen"
            case 'MAIN-LOAD':
                $doc = $this->mymanual->doc_load($type, (int) $this->request->getGet('recid'));
                if ($doc === null) {
                    return $this->response->setStatusCode(404)->setJSON(['error' => 'Document not found.']);
                }
                return $this->response->setJSON($doc);

            case 'MAIN-SAVE':
                $this->mymanual->doc_save($type);
                return redirect()->to(site_url('qmis/mymanual?meaction=MAIN&type=' . $type));

            case 'MAIN-REVISE':
                $this->mymanual->doc_revise($type);
                return redirect()->to(site_url('qmis/mymanual?meaction=MAIN&type=' . $type));

            case 'MAIN-DELETE':
                $this->mymanual->doc_delete($type);
                return redirect()->to(site_url('qmis/mymanual?meaction=MAIN&type=' . $type));

            // remove a wrong file of the current revision: at once, JSON
            case 'FILE-REMOVE':
                $out = $this->mymanual->file_remove($type);
                return $this->response->setStatusCode($out['code'])->setJSON($out['body']);

            // a file of any revision, inline (PDF / images open in the browser), &dl=1 downloads
            case 'FILE':
                $file = $this->mymanual->file($type, $this->request->getGet('id'));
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
                return redirect()->to(site_url('qmis/mymanual?meaction=MAIN&type=' . $type));
        }
    }
}
