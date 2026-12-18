<?php
namespace App\Controllers\Admin;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;
use App\Libraries\Language_lib;
use App\Libraries\Lists;

class App_Controller extends Controller {

    public $session;

    public $image;

    public $validation;

    public $parser;

    public $langs;

    public $lists;
    
    public $languages;
    public $language_lib;

    public function __construct() {
        
        /** Initiate library Language */
        $this->lists = new Lists();
        $this->loadHelpers(); #Load helpers
        $this->setupLanguage();
    }

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger) {
        // Call parent initController
        parent::initController($request, $response, $logger); //don't edit this line

        // Initialize session, validation, parser, and request objects
        $this->session      = \Config\Services::session();
        $this->validation   = \Config\Services::validation();
        $this->parser       = \Config\Services::parser();
        $this->image        = \Config\Services::image('imagick');
        $this->request      = $request;
    }

    protected function loadHelpers() {
        helper(array('url', 'html', 'file', 'text', 'array', 'form','general','date_time','cookie','role','language_admin','image','datatable','setting','td'));
    }

    /** Setup language settings. */
    private function setupLanguage() {
        $this->language_lib = new Language_lib();
        $this->languages = set_language();
        set_languages($this, $this->languages);
        $lng = $this->language_lib->get_langs();
        $this->langs = view('../../public/assets/admin/js/lang.js.php', ['lang' => $lng]);
    }

}
