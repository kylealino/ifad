<?php
namespace App\Models\Fods;

use App\Models\MyHistoryModel;
use CodeIgniter\Model;

class MyProductsModel extends Model
{

    protected $db;

    public function __construct(){
        parent::__construct();
        $this->session = session();
        $this->request = \Config\Services::request();
		$this->mylibzsys = model('App\Models\Fods\MyLibzSysModel');
		$this->db = \Config\Database::connect();
		$this->cuser = $this->session->get('__xsys_myuserzicas__');
        
    }

	public function products_save() { 
		$recid = $this->request->getPostGet('recid');
		$product_code = $this->request->getPostGet('product_code');
		$product_desc = $this->request->getPostGet('product_desc');
		$uom = $this->request->getPostGet('uom');
		$price = $this->request->getPostGet('price');
		$quantity = $this->request->getPostGet('quantity');
		$remarks = $this->request->getPostGet('remarks');

		if (trim((string) $product_desc) === '') {
			echo "
			<script>
			toastr.error('Item description is required!', 'Oops!', {
					progressBar: true,
					closeButton: true,
					timeOut:2000,
				});
			</script>
			";
			die();
		}

		if (empty($recid)) {
			fods_require_access(\Config\AccessCodes::SUPPLIES_ADD, 'Saving');
			//INSERTING HD DATA
			$query = $this->db->query("
				INSERT INTO `mst_products`(
					`product_code`,
					`product_desc`,
					`uom`,
					`price`,
					`quantity`,
					`remarks`,
					`added_by`
				)
				VALUES (?, ?, ?, ?, ?, ?, ?)", 
				[
					$product_code,
					$product_desc,
					$uom,
					$price,
					$quantity,
					$remarks,
					$this->cuser
				]
			);

			if ($query) { MyHistoryModel::log('supplies', $this->db->insertID(), 'CREATED', '', null, $product_code ?: $product_desc); }
			$status = "Product Saved Successfully";
			$color = "success";
		}else{
			fods_require_access(\Config\AccessCodes::SUPPLIES_UPDATE, 'Updating');
			$before = MyHistoryModel::row('mst_products', $recid);
			$query = $this->db->query("
				UPDATE
					`mst_products`
				SET
					`product_code` = ?,
					`product_desc` = ?,
					`uom` = ?,
					`price` = ?,
					`quantity` = ?,
					`remarks` = ?
				WHERE recid = ?
			", [
				$product_code,
				$product_desc,
				$uom,
				$price,
				$quantity,
				$remarks,
				$recid
			]);

			if ($query) { MyHistoryModel::log('supplies', $recid, 'UPDATED', '', MyHistoryModel::diff($before, MyHistoryModel::row('mst_products', $recid)), $product_code ?: $product_desc); }
			$status = "Product Updated Successfully";
			$color = "info";
		}

		if ($query) {
			// Echo JavaScript to show the toast and then redirect
			echo "
			<script>
				document.getElementById('submitBtn').disabled = true;
				toastr.$color('{$status}!', 'Well Done!', {
						progressBar: true,
						closeButton: true,
						timeOut:2000,
					});
				setTimeout(function() {
						window.location.href = 'myproducts?meaction=MAIN'; // Redirect to MAIN view
					}, 1000); // reload after 1 s; the toast still runs its 2.5 s (fods-flash.js carries it over)
			</script>
			";
			exit; // Stop further PHP execution after the toast
		} else {
			// If there's an error, show an alert message
			echo "<script type='text/javascript'>
					alert('An error occurred while executing the query.');
				  </script>";
			exit;
		}
		
	}
	

} //end main class
?>
