<?php

namespace App\Models\Admin;

class Comments_model extends Crud_model {

    protected $table = null;

    function __construct()
    {
        $this->table = 'comments';
        parent::__construct($this->table);
    }

    function GetComment($comment_id)
    {
        $c = $this->db->prefixTable('comments');

        $query = $this->db->query("SELECT $c.* FROM $c WHERE $c.comment_id = '".$comment_id."' LIMIT 0,1");
        return $query->getRowArray();
    }

    function GetReview($review_id)
    {
        $r = $this->db->prefixTable('reviews');

        $query = $this->db->query("SELECT $r.* FROM $r WHERE $r.review_id = '".$review_id."' LIMIT 0,1");
        return $query->getRowArray();
    }

    function Active($comment_id){
        $c = $this->db->prefixTable('comments');

        $data = [
            'active'                    => '1',
            'record_status_code'        => 'update',
            'record_update_user_id'     => takeCookie('user_id'),
            'record_update_date'        => date('Y-m-d G:i:s',time())
        ];

        $this->db->table($c)->where('comment_id', $comment_id)->update($data);

        $db_error = $this->db->error();
        if($db_error['code'] > 0) return array('error' => 1, 'error_message' => $this->db->error());
        else return array('error' => 0, 'error_message' => '');
    }

    function DeleteComment($comment_id)
    {
        $c = $this->db->prefixTable('comments');

        $data = [
            'record_status_code'    => 'delete',
            'record_delete_user_id' => takeCookie('user_id'),
            'record_delete_date'    => date('Y-m-d G:i:s',time())
        ];

        $this->db->table($c)->where('comment_id', $comment_id)->update($data);

        $db_error = $this->db->error();
        if($db_error['code'] > 0) return array('error' => 1, 'error_message' => $this->db->error());
        else return array('error' => 0, 'error_message' => '');
    }

    function ChangeStatusComment($comment_id)
    { 
        $c = $this->db->prefixTable('comments');

        $comment = $this->GetComment($comment_id);

        $data = [
            'active'                => ($comment['active'] == 0) ? 1 : 0,  
            'record_status_code'    => 'update',
            'record_update_user_id' => takeCookie('user_id'),
            'record_update_date'    => date('Y-m-d G:i:s',time())
        ];

        $this->db->table($c)->update($data,array('comment_id' => $comment_id));

        $db_error = $this->db->error();
        if($db_error['code'] > 0) return array('error' => 1, 'error_message' => $this->db->error());
        else return array('error' => 0, 'error_message' => '','active' => $data['active']); 
    }

    function ChangeStatusReview($review_id)
    {
        $r = $this->db->prefixTable('reviews');

        $review = $this->GetReview($review_id);


            if($review['product_type'] == 'universal')
            {
                $universalproduct = $this->GetVotesProductUniversal($review['product_id'],$review['language']);

                $value_votes = round((($universalproduct['no_votes']* $universalproduct['value_votes']) + $review['value_votes']) / ($universalproduct['no_votes'] + 1),2);

                $no_votes = $universalproduct['no_votes'] + 1;

                $this->UpdateVotesProductUniversal($review['product_id'],$review['language'],$no_votes,$value_votes); 
            }

            $data = [
                'active'                => ($review['active'] == 0) ? 1 : 0,  
                'record_status_code'    => 'update',
                'record_update_user_id' => takeCookie('user_id'),
                'record_update_date'    => date('Y-m-d G:i:s',time())
            ];
    
            $this->db->table($r)->update($data,array('review_id' => $review_id));
    
            $db_error = $this->db->error();
            if($db_error['code'] > 0) return array('error' => 1, 'error_message' => $this->db->error());
            else return array('error' => 0, 'error_message' => '','active' => $data['active']);
        
    }

    public function GetVotesProductUniversal($product_id,$language)
    {
        $pi = $this->db->prefixTable('products_info');
        $query = $this->db->query("SELECT $pi.no_votes, $pi.value_votes FROM $pi WHERE $pi.product_id = '".$product_id."' AND $pi.language = '".$language."'") ;
        return $query->getRowArray();
    }

    public function GetVotesProductTd($product_id,$language)
    {
        $tpi = $this->db->prefixTable('td_products_info');
        $query = $this->db->query("SELECT $tpi.no_votes, $tpi.value_votes FROM $tpi WHERE $tpi.product_id = '".$product_id."' AND $tpi.language = '".$language."'") ;
        return $query->getRowArray();
    }

    function UpdateVotesProductUniversal($product_id,$language, $no_votes, $value_votes)
    {
        $pi = $this->db->prefixTable('products_info');

        $data = [
            'no_votes'                  => $no_votes,
            'value_votes'               => $value_votes
        ];

        $this->db->table($pi)->where('product_id', $product_id)->where('language', $language)->update($data);
    }

    function UpdateVotesProductTd($product_id,$language, $no_votes, $value_votes)
    {
        $tpi = $this->db->prefixTable('td_products_info');

        $data = [
            'no_votes'                  => $no_votes,
            'value_votes'               => $value_votes
        ];

        $this->db->table($tpi)->where('product_id', $product_id)->where('language', $language)->update($data);
    }

    function ActiveReview($review_id)
    {
        $r = $this->db->prefixTable('reviews');

        $review =  $this->GetReview($review_id);

        if($review['value_votes'] > 0 && $review['active'] == 0) :
            if($review['product_type'] == 'universal')
            {
                $universalproduct = $this->GetVotesProductUniversal($review['product_id'],$review['language']);
                $value_votes = round((($universalproduct['no_votes']* $universalproduct['value_votes']) + $review['value_votes']) / ($universalproduct['no_votes'] + 1),2);
                $no_votes = $universalproduct['no_votes'] + 1;

                $this->UpdateVotesProductUniversal($review['product_id'],$review['language'],$no_votes,$value_votes); 
            }

            if($review['product_type'] == 'td')
            {
                $tdproduct = $this->GetVotesProductTd($review['product_id'],$review['language']);
                $value_votes = round((($tdproduct['no_votes']* $tdproduct['value_votes']) + $review['value_votes']) / ($tdproduct['no_votes'] + 1),2);
                $no_votes = $tdproduct['no_votes'] + 1;

                $this->UpdateVotesProductTd($review['product_id'],$review['language'],$no_votes,$value_votes); 
            }
            
        endif;

        $data = [
            'active'                    => '1',
            'record_status_code'        => 'update',
            'record_update_user_id'     => takeCookie('user_id'),
            'record_update_date'        => date('Y-m-d G:i:s',time())
        ];

        $this->db->table($r)->where('review_id', $review_id)->update($data);

        $db_error = $this->db->error();
        if($db_error['code'] > 0) return array('error' => 1, 'error_message' => $this->db->error());
        else return array('error' => 0, 'error_message' => '');
    }

    function Deletereview($review_id)
    {
        $r = $this->db->prefixTable('reviews');

        $data = [
            'record_status_code'    => 'delete',
            'record_delete_user_id' => takeCookie('user_id'),
            'record_delete_date'    => date('Y-m-d G:i:s',time())
        ];

        $this->db->table($r)->where('review_id', $review_id)->update($data);

        $db_error = $this->db->error();
        if($db_error['code'] > 0) return array('error' => 1, 'error_message' => $this->db->error());
        else return array('error' => 0, 'error_message' => '');
    }
}