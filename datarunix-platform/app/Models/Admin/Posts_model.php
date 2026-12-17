<?php

namespace App\Models\Admin;

class Posts_model extends Crud_model {

    protected $table = null;

    function __construct()
    {
        $this->table = 'posts';
        parent::__construct($this->table);
    }

    function GetPost($post_id)
    {
        $p = $this->db->prefixTable('posts');

        $query = $this->db->query("SELECT * FROM $p WHERE $p.post_id = '".$post_id."' LIMIT 0,1");
        return $query->getRowArray();
    }

    function GetPostsInfo($post_id){
        $pi = $this->db->prefixTable('posts_info');

        $query = $this->db->query("SELECT * FROM $pi WHERE post_id = '".$post_id."'");
        return $query->getResultArray();
    }

    function AddPost($data)
    {
        $data_db = [
            'category_id'               => $data['category_id'],
            'user_id'                   => $data['user_id'],
            'recommended'               => $data['recommended'],
            'post_date'                 => $data['post_date'],
            'active'                    => $data['active'],
            'record_status_code'        => 'insert',
            'record_insert_user_id'     => takeCookie('user_id'),
            'record_insert_date'        => date(get_setting("mysql"),time())
        ];

        $this->db->transBegin();

            $p = $this->db->prefixTable('posts');
            $pi = $this->db->prefixTable('posts_info');

            $this->db->table($p)->insert($data_db);
            $posts_id = $this->db->insertId();

            if(is_array($data['posts']) && count($data['posts']) > 0) :
                foreach($data['posts'] as $language => $post_value) :

                    $post_value['url'] = (!empty($post_value['url'])) ? url_title($post_value['url'], '-', true) :  (!empty($post_value['name']) ? url_title($post_value['name'], '-', true) : '');
                    $post_value['language'] = $language;
                    $post_value['post_id']  = $posts_id;

                    $this->db->table($pi)->insert($post_value);
                endforeach;
            endif;

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return array('error' => 1, 'error_message' => $this->db->error());
        } else {
            $this->db->transCommit();
            return array('error' => 0, 'error_message' => '','post_id' => $posts_id);
        }
    }

    function EditPost($post_id,$data)
    {
        $data_db = [
            'category_id'               => $data['category_id'],
            'user_id'                   => $data['user_id'],
            'recommended'               => $data['recommended'],
            'post_date'                 => $data['post_date'],
            'active'                    => $data['active'],
            'record_status_code'        => 'update',
            'record_update_user_id'     => takeCookie('user_id'),
            'record_update_date'        => date(get_setting("mysql"),time())
        ];

        $this->db->transBegin();

            $p = $this->db->prefixTable('posts');
            $pi = $this->db->prefixTable('posts_info');

            $this->db->table($p)->where('post_id', $post_id)->update($data_db);

            if(is_array($data['posts']) && count($data['posts']) > 0) :
                foreach($data['posts'] as $language => $post_value) :

                    $post_value['url'] = (!empty($post_value['url'])) ? url_title($post_value['url'], '-', true) :  (!empty($post_value['name']) ? url_title($post_value['name'], '-', true) : '');
                    $post_value['language'] = $language;
                    $post_value['post_id']  = $post_id;

                    $this->db->table($pi)->replace($post_value);
                endforeach;
            endif;

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return array('error' => 1, 'error_message' => $this->db->error());
        } else {
            $this->db->transCommit();
            return array('error' => 0, 'error_message' => '');
        }
    }

    function DeletePost($post_id)
    {
        $p = $this->db->prefixTable('posts');

        $data = [
            'record_status_code'    => 'delete',
            'record_delete_user_id' => takeCookie('user_id'),
            'record_delete_date'    => date('Y-m-d G:i:s',time())
        ];

        $this->db->table($p)->where('post_id', $post_id)->update($data);

        $db_error = $this->db->error();
        if($db_error['code'] > 0) return array('error' => 1, 'error_message' => $this->db->error());
        else return array('error' => 0, 'error_message' => '');
    }

    function DeleteOldPostImage($post_id)
    {
        $post = $this->GetPost($post_id);

        cdn_delete(get_setting("img_path_posts"), $post['img']);

        cdn_delete(get_setting("img_path_posts_thumb"), $post['img']);  
    }

    function UpdatePostImage($ImageName,$post_id)
    {
        $p = $this->db->prefixTable('posts');

        if($ImageName)
        {
            $this->db->table($p)->where( 'post_id', $post_id )->update( [ 'img' => $ImageName ]);
            $db_error = $this->db->error();                                                                
            if($db_error['code'] > 0) return $this->db->error();
            else return false;
        }
        
    }

    function ChangeStatusPost($post_id)
    { 
        $p = $this->db->prefixTable('posts');  
        $post = $this->GetPost($post_id);
        $data = [
            'active'                => ($post['active'] == 0) ? 1 : 0,  
            'record_status_code'    => 'update',
            'record_update_user_id' => takeCookie('user_id'),
            'record_update_date'    => date('Y-m-d G:i:s',time())
        ];

        $this->db->table($p)->update($data,array('post_id' => $post_id));

        $db_error = $this->db->error();
        if($db_error['code'] > 0) return array('error' => 1, 'error_message' => $this->db->error());
        else return array('error' => 0, 'error_message' => '','active' => $data['active']); 
    }

    function GetPostCategory($category_id)
    {
        $pc = $this->db->prefixTable('posts_categories');

        $query = $this->db->query("SELECT * FROM $pc WHERE category_id = '".$category_id."' LIMIT 0,1");
        return $query->getRowArray();
    }

    function GetPostCategoryInfo($category_id){
        $pci = $this->db->prefixTable('posts_categories_info');

        $query = $this->db->query("SELECT * FROM $pci WHERE category_id = '".$category_id."'");
        return $query->getResultArray();
    }

    function GetAllPostsCategories()
    {
        $pc = $this->db->prefixTable('posts_categories');
        $pci = $this->db->prefixTable('posts_categories_info');

        $query = $this->db->query("SELECT $pci.*
                                    FROM $pc
                                    INNER JOIN $pci ON $pci.category_id = $pc.category_id
                                    WHERE ($pc.active = '1' AND $pc.record_status_code <> 'delete') ORDER BY $pci.name ASC");
        if($query)
            return multiple_parses_language_info($query->getResultArray());
        else
            return false;

    }

    function AddPostCategory($data)
    {
        $data_db = [
            'active'                    => $data['active'],
            'record_status_code'        => 'insert',
            'record_insert_user_id'     => takeCookie('user_id'),
            'record_insert_date'        => date('Y-m-d G:i:s',time())
        ];

        $this->db->transBegin();

            $pc = $this->db->prefixTable('posts_categories');
            $pci = $this->db->prefixTable('posts_categories_info');

            $this->db->table($pc)->insert($data_db);
            $category_id = $this->db->insertId();

            if(is_array($data['categories']) && count($data['categories']) > 0) :
                foreach($data['categories'] as $language => $category_value) :

                    $category_value['url'] = (!empty($category_value['url'])) ? url_title($category_value['url'], '-', true) :  (!empty($category_value['name']) ? url_title($category_value['name'], '-', true) : '');
                    $category_value['language'] = $language;
                    $category_value['category_id'] = $category_id;

                    $this->db->table($pci)->insert($category_value);
                endforeach;
            endif;

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return array('error' => 1, 'error_message' => $this->db->error());
        } else {
            $this->db->transCommit();
            return array('error' => 0, 'error_message' => '');
        }
    }

    function EditPostCategory($category_id,$data)
    {
        $data_db = [
            'active'                    => $data['active'],
            'record_status_code'        => 'update',
            'record_update_user_id'     => takeCookie('user_id'),
            'record_update_date'        => date('Y-m-d G:i:s',time())
        ];

        $this->db->transBegin();

            $pc = $this->db->prefixTable('posts_categories');
            $pci = $this->db->prefixTable('posts_categories_info');

            $this->db->table($pc)->where('category_id', $category_id)->update($data_db);

            if(is_array($data['categories']) && count($data['categories']) > 0) :
                foreach($data['categories'] as $language => $category_value) :

                    $category_value['url'] = (!empty($category_value['url'])) ? url_title($category_value['url'], '-', true) :  (!empty($category_value['name']) ? url_title($category_value['name'], '-', true) : '');
                    $category_value['language'] = $language;
                    $category_value['category_id'] = $category_id;

                    $this->db->table($pci)->replace($category_value);
                endforeach;
            endif;

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return array('error' => 1, 'error_message' => $this->db->error());
        } else {
            $this->db->transCommit();
            return array('error' => 0, 'error_message' => '');
        }
    }

    function DeletePostCategory($category_id)
    {
        $pc = $this->db->prefixTable('posts_categories');

        $data = [
            'record_status_code'    => 'delete',
            'record_delete_user_id' => takeCookie('user_id'),
            'record_delete_date'    => date('Y-m-d G:i:s',time())
        ];

        $this->db->table($pc)->where('category_id', $category_id)->update($data);

        $db_error = $this->db->error();
        if($db_error['code'] > 0) return array('error' => 1, 'error_message' => $this->db->error());
        else return array('error' => 0, 'error_message' => '');
    }

    function ChangeStatusPostCategory($category_id)
    { 
        $pc = $this->db->prefixTable('posts_categories');  
        $post_category = $this->GetPostCategory($category_id);
        $data = [
            'active'                => ($post_category['active'] == 0) ? 1 : 0,  
            'record_status_code'    => 'update',
            'record_update_user_id' => takeCookie('user_id'),
            'record_update_date'    => date('Y-m-d G:i:s',time())
        ];

        $this->db->table($pc)->update($data,array('category_id' => $category_id));

        $db_error = $this->db->error();
        if($db_error['code'] > 0) return array('error' => 1, 'error_message' => $this->db->error());
        else return array('error' => 0, 'error_message' => '','active' => $data['active']); 
    }
}