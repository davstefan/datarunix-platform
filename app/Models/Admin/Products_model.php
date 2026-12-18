<?php

namespace App\Models\Admin;

class Products_model extends Crud_model
{

    protected $table = null;

    function __construct()
    {
        $this->table = 'products_attributes_types';
        parent::__construct($this->table);
    }

    public function GetProduct($product_id)
    {
        $p  = $this->db->prefixTable('products');
        $a  = $this->db->prefixTable('applications');
        $ai = $this->db->prefixTable('applications_info');

        return $this->db->table($p . ' as p')
            ->select('p.*')
            ->select('a.application_id')
            ->select('ai.name as application_name')
            ->join($a . ' as a', 'a.application_id = p.application_id', 'left')
            ->join($ai . ' as ai', "ai.application_id = a.application_id AND ai.language = '" . get_setting('app_language') . "'", 'left')
            ->where('p.product_id', $product_id)
            ->where("p.record_status_code <>", 'delete')
            ->limit(1)
            ->get()
            ->getRowArray();
    }


    public function GetProductInfo($product_id)
    {
        $pi = $this->db->prefixTable('products_info');

        return $this->db->table($pi)
            ->select('*')
            ->where($pi . '.product_id', $product_id)
            ->get()
            ->getResultArray();
    }

    public function GetProductImage($image_id)
    {
        $phi = $this->db->prefixTable('products_has_images');

        return $this->db->table($phi)
            ->select($phi . '.*')
            ->where($phi . '.image_id', $image_id)
            ->limit(1)
            ->get()
            ->getRowArray();
    }

    public function GetProductImages($product_id)
    {
        $phi = $this->db->prefixTable('products_has_images');

        return $this->db->table($phi)
            ->select($phi . '.*')
            ->where($phi . '.product_id', $product_id)
            ->get()
            ->getResultArray();
    }



    function AddProduct($data)
    {
        $data_db = [
            'application_id'                    => $data['application_id'],
            'active'                    => $data['active'],
            'storage_quota_gb'          => $data['storage_quota_gb'] ?? null,
            'price_eur'                 => $data['price_eur'] ?? null,
            'price_usd'                 => $data['price_usd'] ?? null,
            'record_status_code'        => 'insert',
            'record_insert_user_id'     => takeCookie('user_id'),
            'record_insert_date'        => date('Y-m-d G:i:s', time())
        ];

        $this->db->transBegin();

        $p = $this->db->prefixTable('products');
        $pi = $this->db->prefixTable('products_info');


        $this->db->table($p)->insert($data_db);
        $product_id = $this->db->insertID();

        if (is_array($data['products']) && count($data['products']) > 0) :
            foreach ($data['products'] as $language => $product_value) :

                $product_value['url'] = url_title(condition($product_value['url'], $product_value['name']), '-', true);
                $product_value['language'] = $language;
                $product_value['product_id'] = $product_id;

                $this->db->table($pi)->insert($product_value);
            endforeach;
        endif;


        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return array('error' => 1, 'error_message' => $this->db->error());
        } else {
            $this->db->transCommit();
            return array('error' => 0, 'error_message' => '', 'product_id' => $product_id);
        }
    }

    function EditProduct($product_id, $data)
    {
        $data_db = [
            'application_id'                    => $data['application_id'],
            'active'                    => $data['active'],
            'storage_quota_gb'          => $data['storage_quota_gb'] ?? null,
            'price_eur'                 => $data['price_eur'] ?? null,
            'price_usd'                 => $data['price_usd'] ?? null,
            'record_status_code'        => 'update',
            'record_update_user_id'     => takeCookie('user_id'),
            'record_update_date'        => date('Y-m-d G:i:s', time())
        ];

        $this->db->transBegin();

        $p = $this->db->prefixTable('products');
        $pi = $this->db->prefixTable('products_info');


        $this->db->table($p)->where('product_id', $product_id)->update($data_db);

        if (is_array($data['products']) && count($data['products']) > 0) :
            foreach ($data['products'] as $language => $product_value) :
                //dump($product_value);
                //$product_value['url'] = url_title(condition($product_value['url'],$product_value['name']), '-', true);
                $product_value['language'] = $language;
                $product_value['product_id'] = $product_id;

                if (row_exists($pi, "language = '$language' AND product_id = '$product_id'"))
                    $this->db->table($pi)->where('product_id', $product_id)->where('language', $language)->update($product_value);
                else
                    $this->db->table($pi)->insert($product_value);
            endforeach;
        endif;



        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return array('error' => 1, 'error_message' => $this->db->error());
        } else {
            $this->db->transCommit();
            return array('error' => 0, 'error_message' => '', 'product_id' => $product_id);
        }
    }

    public function DeleteProduct($product_id)
    {
        $p = $this->db->prefixTable('products');

        $data = [
            'record_status_code'     => 'delete',
            'record_delete_user_id'  => takeCookie('user_id'),
            'record_delete_date'     => date('Y-m-d G:i:s', time()),
        ];

        $this->db->table($p)
            ->where('product_id', $product_id)
            ->update($data);

        $db_error = $this->db->error();

        if ($db_error['code'] > 0) {
            return [
                'error'         => 1,
                'error_message' => $db_error,
            ];
        }

        return [
            'error'         => 0,
            'error_message' => '',
        ];
    }



    public function UpdateProductsImage($imageName, $product_id)
    {
        if (empty($imageName)) {
            return false;
        }

        $p = $this->db->prefixTable('products');

        $this->db->table($p)
            ->where('product_id', $product_id)
            ->update(['img' => $imageName]);

        $db_error = $this->db->error();
        if ($db_error['code'] > 0) {
            return [
                'error' => 1,
                'error_message' => $db_error,
            ];
        }

        return false;
    }

    public function UpdateProductsImages($imageName, $product_id, $position)
    {
        if (empty($imageName)) {
            return false;
        }

        $phi = $this->db->prefixTable('products_has_images');

        $data_db = [
            'product_id' => $product_id,
            'name'       => $imageName,
            'position'   => $position,
        ];

        $this->db->table($phi)->insert($data_db);

        $db_error = $this->db->error();
        if ($db_error['code'] > 0) {
            return [
                'error' => 1,
                'error_message' => $db_error,
            ];
        }

        return false;
    }


    public function DeleteProductImage($image_id)
    {
        $image = $this->GetProductImage($image_id);

        if (!empty($image['name'])) {
            cdn_delete(get_setting('img_path_product'), $image['name']);
            cdn_delete(get_setting('img_path_product_thumb'), $image['name']);
            cdn_delete(get_setting('img_path_product_adm'), $image['name']);
        }

        $phi = $this->db->prefixTable('products_has_images');

        $this->db->table($phi)
            ->where('image_id', $image_id)
            ->delete();

        $db_error = $this->db->error();

        if ($db_error['code'] > 0) {
            return [
                'error'         => 1,
                'error_message' => $db_error,
            ];
        }

        return false;
    }

    public function DeleteOldProductImage($product_id)
    {
        $product = $this->GetProduct($product_id);

        if (!empty($product['img'])) {
            cdn_delete(get_setting('img_path_product'), $product['img']);
        }

        return false;
    }


    public function ChangeStatusProducts($product_id)
    {
        $p = $this->db->prefixTable('products');

        $product = $this->GetProduct($product_id);

        $data = [
            'active'                 => ($product['active'] == 0) ? 1 : 0,
            'record_status_code'     => 'update',
            'record_update_user_id'  => takeCookie('user_id'),
            'record_update_date'     => date('Y-m-d G:i:s', time()),
        ];

        $this->db->table($p)
            ->where('product_id', $product_id)
            ->update($data);

        $db_error = $this->db->error();

        if ($db_error['code'] > 0) {
            return [
                'error'         => 1,
                'error_message' => $db_error,
            ];
        }

        return [
            'error'          => 0,
            'error_message'  => '',
            'active'         => $data['active'],
        ];
    }





    function UploadImage($img, $url)
    {
        #dump_exit($img['basename']);
        $path_tmp = get_setting("img_path_product_tmp");
        $path = get_setting("img_path_product");
        $path_thumb = get_setting("img_path_product_thumb");
        $path_adm = get_setting("img_path_product_adm");

        $contents = file_get_contents($url);
        $save_path = $path_tmp . $img['basename'];
        file_put_contents($save_path, $contents);

        $imgName = ImageCreateLib('product', $img['basename']);
        $thumbName = ImageCreateLib('thumb_product', $img['basename']);
        $admName = ImageCreateLib('adm_product', $img['basename']);

        /** delete tmp image */
        if (file_exists($path_tmp . $img['basename']))
            unlink($path_tmp . $img['basename']);

        $webp = create_webp($path, $imgName);
        $webpt = create_webp($path_thumb, $thumbName);
        $webpadm = create_webp($path_adm, $admName);

        cdn_copy($path, $webp['name']);
        cdn_copy($path_thumb, $webpt['name']);
        cdn_copy($path_adm, $webpadm['name']);

        return (!$webpt['name'] && !$webp['name'] && !$webpadm['name']) ?  ['status' => 'error', 'message' => '', 'img' => ''] : ['status' => 'success', 'message' => '', 'img' => $webp['name']];
    }


    /**
     * Get product with info for document generation in specified language
     *
     * @param int $product_id
     * @param string $language Language code (e.g., 'ro', 'en')
     * @return array|null
     */
    public function GetProductForDocument($product_id, $language = 'ro')
    {
        $p  = $this->db->prefixTable('products');
        $pi = $this->db->prefixTable('products_info');
        $a  = $this->db->prefixTable('applications');
        $ai = $this->db->prefixTable('applications_info');

        return $this->db->table($p . ' as p')
            ->select('p.*')
            ->select('pi.name as product_name, pi.description as product_description, pi.short_description as product_short_description, pi.price as price')
            ->select('ai.name as application_name')
            ->join($pi . ' as pi', "pi.product_id = p.product_id AND pi.language = '" . $this->db->escapeString($language) . "'", 'left')
            ->join($a . ' as a', 'a.application_id = p.application_id', 'left')
            ->join($ai . ' as ai', "ai.application_id = a.application_id AND ai.language = '" . $this->db->escapeString($language) . "'", 'left')
            ->where('p.product_id', $product_id)
            ->where('p.record_status_code <>', 'delete')
            ->limit(1)
            ->get()
            ->getRowArray();
    }
}
