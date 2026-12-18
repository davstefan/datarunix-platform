<?php
namespace App\Controllers\Admin;

use App\Models\Admin\Comments_model;
class Comments extends Security_Controller {

    protected $db;
    protected $commentsModel;
    function __construct() {
        parent::__construct();
        $this->db = db_connect('default');
        $this->commentsModel        = model(Comments_model::class);
    }

    private function load_header(){
        $data = [];
        $data['roles'] = $this->roles;

        $data['custom_css'] = [
        ]; 

        $data['custom_js'] = [
            'assets/admin/js/modules/comments.js'
        ];
        
        $data['langs'] = $this->langs;
        
        $data['topright'] = view('admin/layout/top-right',$data);
        echo view('admin/layout/head',$data)
            .view('admin/layout/left',$data);
    }
      
    private function load_footer(){
        echo view('admin/layout/bottom')
            .view('admin/layout/footer'); 
    }

    function index()
    {
        $data = [];
        verify_permission('comments','permission_r');
        $data['roles'] = $this->roles;

        $data['languages'] = get_languages();

        $this->load_header(); #load header view;

        echo view('admin/comments/index',$data);
        
        $this->load_footer(); #load footer view;
    }

    function reviews()
    {
        $data = [];
        verify_permission('comments_tab_1','permission_r');
        $data['roles'] = $this->roles;

        $data['languages'] = get_languages();

        $this->load_header(); #load header view;

        echo view('admin/comments/reviews',$data);
        
        $this->load_footer(); #load footer view;
    }

    function activecomment()
    {
        $comment_id = post_sanitize('item_id',true);

        $active = $this->commentsModel->Active($comment_id);

        if($active['error'] == 0)
        {
            $response_array = [
                'message'       => l('a-activate-succesfully'),
                'status'        => 'success'
            ]; 
        }
        else
        {
            $response_array = ['status' => 'error','message' => $delete['error_message']];
        }

        return $this->response->setJSON($response_array);
    }

    function activecomments()
    {
        $comments = post_sanitize('comments',true);

        if(!empty($comments)){  //$comment is mandatory;

            foreach($comments as $comment) :
                if($comment > 0) $this->commentsModel->Active($comment);
            endforeach;
            
            #save comment in db;
            $response_array = ['status' => 'success','message' => l('a-activate-succesfully')];	      
        }
        else
            $response_array = ['status' => 'error','message' => l('a-select-one-review')];
                
        return $this->response->setJSON($response_array);
    }

    function deletecomment()
    {
        $comment_id = post_sanitize('item_id',true); 
        
        $delete = $this->commentsModel->DeleteComment($comment_id);
        
        if($delete['error'] == 0)
        {
            $response_array = [
                'message'       => l('a-delete-succesfully'),
                'status'        => 'success'
            ]; 
        }
        else
        {
            $response_array = ['status' => 'error','message' => $delete['error_message']];
        }

        return $this->response->setJSON($response_array);
    }
    
    public function deletecomments()
    {
        $comments = post_sanitize('comments',true);

        if(!empty($comments)){  //reviews is mandatory;

            foreach($comments as $comment_id) :
                if($comment_id > 0) $this->commentsModel->DeleteComment($comment_id);
            endforeach;

            #save comment in db;
            $response_array = ['status' => 'success','message' => l('a-delete-succesfully')];	      
        }
        else
            $response_array = ['status' => 'error','message' => l('a-select-one-review')]; 	    
        
        return $this->response->setJSON($response_array);
    }

    function changestatus_comment()
    {
        $comment_id = post_sanitize('item_id',true); 
        
        $change_status = $this->commentsModel->ChangeStatusComment($comment_id);
        
        if($change_status['error'] == 0)
        {
            $response_array = [
                'status'        => 'success',
                'active'        =>  $change_status['active'],
                'message'       => ($change_status['active'] == 1) ? l('a-active') : l('a-inactive')
            ]; 
        }
        else
        {
            $response_array = ['status' => 'error','message' => $delete['error_message']];
        }
        return $this->response->setJSON($response_array);
    }

    function changestatus_review()
    {
        $review_id = post_sanitize('item_id',true);

            $change_status = $this->commentsModel->ChangeStatusReview($review_id);
        
            if($change_status['error'] == 0)
            {
                $response_array = [
                    'status'        => 'success',
                    'active'        =>  $change_status['active'],
                    'message'       => ($change_status['active'] == 1) ? l('a-active') : l('a-inactive')
                ]; 
            }
            else
            {
                $response_array = ['status' => 'error','message' => $delete['error_message']];
            }
            return $this->response->setJSON($response_array);
    }

    function posts_comments_server_side(){

        $languages = get_languages();

        if (count($languages) > 1) {
            $aColumns = array('c.comment_id', 'c.comment_id', 'c.comment_id', 'c.language','c.username', 'c.comment',  'c.record_insert_date','c.active');
        } else {
            $aColumns = array('c.comment_id', 'c.comment_id', 'c.comment_id', 'c.username', 'c.comment',  'c.record_insert_date','c.active');
        }

        $aColumns = array('c.comment_id', 'c.comment_id', 'c.comment_id', 'c.language','c.username', 'c.comment',  'c.record_insert_date','c.active');

        $sTable = "comments";

        /** Limit */
        $sLimit = dt_limit($_GET);

        /** Order */
		$sOrder = dt_order($_GET,$aColumns,'c.comment_id DESC');
		#$sOrder = 'ORDER BY r.role_id ASC';

        /** Where */
        $cond_permission = ($this->roles['comments']['permission_r'] == 2) ? " AND c.record_insert_user_id = '".$takeCookie('user_id')."'" : '';
        $cond_language = (isset($_GET['select_language']) && !empty($_GET['select_language'])) ? ' AND c.language = "'.$_GET['select_language'].'"' : '';

        $where = "c.record_status_code <> 'delete' $cond_permission $cond_language"; 
		$sWhere =dt_where($_GET,$aColumns,$where);
         
        $sQuery = "SELECT ".str_replace(" , ", " ", implode(", ", $aColumns))."
                    FROM   $sTable as c
                    $sWhere
        "; 
        
        $_sQuery = $sQuery.' '.$sOrder.' '.$sLimit;
        #print_r($_sQuery);
        $rResult = $this->db->query($_sQuery);
        
        /* * Output * */
		$output = dt_output($sQuery,$_GET);

        $permis['edit']    = ($this->roles['comments']['permission_w'] == 0) ? 'd-none' : '';
        $permis['read']    = ($this->roles['comments']['permission_r'] == 0) ? 'd-none' : '';
        $permis['delete']  = ($this->roles['comments']['permission_d'] == 0) ? 'd-none' : '';
        
        foreach($rResult->getResultArray() as $result) 
        {
            $permis['view_active'] = ($result['active'] == '1') ? 'd-none' : '';

            $row = array();
            $row[] = $result['comment_id'];
            $row[] = '<input type="checkbox" name="data['.$result['comment_id'].']" id="data['.$result['comment_id'].']" value="'.$result['comment_id'].'">';
            $row[] = '<div class="button-list">
                        <a class="btn btn-danger btn-sm btn-icon delete_item_datatable '.$permis['delete'].'" data-url="'.site_url('admin/comments/deletecomment').'" data-item_id="'.$result['comment_id'].'" data-datatable_id="datatable_comment" title="'.l('a-simple-delete').'"><i class="fal fa-trash-alt"></i></a>
                        <a class="btn btn-success btn-sm btn-icon active_item_datatable '. $permis['view_active'].' '.$permis['edit'].'" data-url="'.site_url('admin/comments/activecomment').'" data-item_id="'.$result['comment_id'].'" data-datatable_id="datatable_comment" ><i class="fal fa-check"></i></a>
                      </div>';

            if (count($languages) > 1) {
                $row[] = ($result['language']) ? l('a-language-'.$result['language']) : '';
            }

            $row[] = $result['username'];
            $row[] = $result['comment'];
            $row[] = (null !== $result['record_insert_date']) ? custom_datetime($result['record_insert_date']) : '';
            $row[] = get_active($result, 'admin/comments/changestatus_comment', 'comment_id', 'datatable_comment');


            $output['aaData'][] = $row;
        }
        
        return $this->response->setJSON($output); 
    }

    function activereview()
    {
        $review_id = post_sanitize('item_id',true);

        $active = $this->commentsModel->ActiveReview($review_id);

        if($active['error'] == 0)
        {
            $response_array = [
                'message'       => l('a-activate-succesfully'),
                'status'        => 'success'
            ]; 
        }
        else
        {
            $response_array = ['status' => 'error','message' => $delete['error_message']];
        }

        return $this->response->setJSON($response_array);
    }

    function deletereview()
    {
        $review_id = post_sanitize('item_id',true); 
        
        $delete = $this->commentsModel->DeleteReview($review_id);
        
        if($delete['error'] == 0)
        {
            $response_array = [
                'message'       => l('a-delete-succesfully'),
                'status'        => 'success'
            ]; 
        }
        else
        {
            $response_array = ['status' => 'error','message' => $delete['error_message']];
        }

        return $this->response->setJSON($response_array);
    }

    function activereviews()
    {
        $reviews = post_sanitize('reviews',true);

        if(!empty($reviews)){  //$comment is mandatory;

            foreach($reviews as $review_id) :
                if($review_id > 0) $this->commentsModel->ActiveReview($review_id);
            endforeach;
            
            #save comment in db;
            $response_array = ['status' => 'success','message' => l('a-activate-succesfully')];	      
        }
        else
            $response_array = ['status' => 'error','message' => l('a-select-one-review')];
                
        return $this->response->setJSON($response_array);
    }

    public function deletereviews()
    {
        $reviews = post_sanitize('reviews',true);

        if(!empty($reviews)){  //reviews is mandatory;

            foreach($reviews as $review_id) :
                if($review_id > 0) $this->commentsModel->DeleteReview($review_id);
            endforeach;

            #save comment in db;
            $response_array = ['status' => 'success','message' => l('a-delete-succesfully')];	      
        }
        else
            $response_array = ['status' => 'error','message' => l('a-select-one-review')]; 	    
        
        return $this->response->setJSON($response_array);
    }

    function reviews_server_side(){
        $languages = get_languages();

        if (count($languages) > 1) {
            $aColumns = array('r.review_id', 'r.review_id', 'r.review_id', 'r.language','r.username', 'r.title','r.comment', 'r.product_url', 'r.record_insert_date','r.active');
        } else {
            $aColumns = array('r.review_id', 'r.review_id', 'r.review_id', 'r.username', 'r.title','r.comment', 'r.product_url', 'r.record_insert_date','r.active');
        }

        $sTable = "reviews";

        /** Limit */
        $sLimit = dt_limit($_GET);

        /** Order */
		$sOrder = dt_order($_GET,$aColumns,'r.review_id DESC');
		#$sOrder = 'ORDER BY r.role_id ASC';

        /** Where */
        $cond_permission = ($this->roles['comments']['permission_r'] == 2) ? " AND r.record_insert_user_id = '".$takeCookie('user_id')."'" : '';
        $cond_language = (isset($_GET['select_language']) && !empty($_GET['select_language'])) ? ' AND r.language = "'.$_GET['select_language'].'"' : '';

        $where = "r.record_status_code <> 'delete' $cond_permission $cond_language"; 
		$sWhere =dt_where($_GET,$aColumns,$where);
         
        $sQuery = "SELECT ".str_replace(" , ", " ", implode(", ", $aColumns)).",r.product_name
                    FROM   $sTable as r
                    $sWhere
        "; 
        
        $_sQuery = $sQuery.' '.$sOrder.' '.$sLimit;
        #print_r($_sQuery);
        $rResult = $this->db->query($_sQuery);
        
        /* * Output * */
		$output = dt_output($sQuery,$_GET);

        $permis['edit']    = ($this->roles['comments_tab_1']['permission_w'] == 0) ? 'd-none' : '';
        $permis['read']    = ($this->roles['comments_tab_1']['permission_r'] == 0) ? 'd-none' : '';
        $permis['delete']  = ($this->roles['comments_tab_1']['permission_d'] == 0) ? 'd-none' : '';
        
        foreach($rResult->getResultArray() as $result) 
        {
            $permis['view_active'] = ($result['active'] == '1') ? 'd-none' : '';

            $row = array();
            $row[] = $result['review_id'];
            $row[] = '<input type="checkbox" name="data['.$result['review_id'].']" id="data['.$result['review_id'].']" value="'.$result['review_id'].'">';
            $row[] = '<div class="button-list">
                        <a class="btn btn-danger btn-sm btn-icon delete_item_datatable '.$permis['delete'].'" data-url="'.site_url('admin/comments/deletereview').'" data-item_id="'.$result['review_id'].'" data-datatable_id="datatable_review" title="'.l('a-simple-delete').'"><i class="fal fa-trash-alt"></i></a>
                        <a class="btn btn-success btn-sm btn-icon active_item_datatable '. $permis['view_active'].' '.$permis['edit'].'" data-url="'.site_url('admin/comments/activereview').'" data-item_id="'.$result['review_id'].'" data-datatable_id="datatable_review" ><i class="fal fa-check"></i></a>
                      </div>';
            if (count($languages) > 1) {
                $row[] = ($result['language']) ? l('a-language-'.$result['language']) : '';
            }
            $row[] = $result['username'];
            $row[] = $result['title'];
            $row[] = $result['comment'];
            $row[] = '<a href="'.site_url($result['product_url']).'" target="_blank">'.$result['product_name'].'</a>';
            $row[] = (null !== $result['record_insert_date']) ? custom_datetime($result['record_insert_date']) : '';
            $row[] = get_active($result, 'admin/comments/changestatus_review', 'review_id', 'datatable_review');


            $output['aaData'][] = $row;
        }
        return $this->response->setJSON($output); 
    }
    
}