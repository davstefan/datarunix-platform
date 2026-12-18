<?php

require FCPATH . '../vendor/autoload.php';

use Intervention\Image\ImageManagerStatic as Image;


/**
 * use to manipulate image
 *
 * @param string $type
 * @param string $fileName
 * @param string $imgsavepath if null same path rewrite original image
 * @return print imgname
 * https://image.intervention.io/v2
 */
if (!function_exists('ImageCreateLib')) {

    function ImageCreateLib($type, $fileName, $imgsavepath = null, $width = null, $height = null)
    {

        #$path = FCPATH .get_setting("img_path_users"); #absolut path
        $filenamethumb = false;

        switch ($type) {
            case 'thumb_user':
                $img = Image::make(get_setting("img_path_users") . $fileName);
                $img->fit(get_setting("width_user"), get_setting("height_user"), function ($constraint) {
                    $constraint->upsize();
                });
                $savepath = ($imgsavepath) ? $imgsavepath . $fileName : get_setting("img_path_users") . $fileName;
                $img->save($savepath);
                $filenamethumb = $img->basename;
                $img->destroy();
                return $filenamethumb;
                break;

            case 'thumb_customer':
                $img = Image::make(get_setting("img_path_customers") . $fileName);
                $img->fit(get_setting("width_customer"), get_setting("height_customer"), function ($constraint) {
                    $constraint->upsize();
                });
                $savepath = ($imgsavepath) ? $imgsavepath . $fileName : get_setting("img_path_customers") . $fileName;
                $img->save($savepath);
                $filenamethumb = $img->basename;
                $img->destroy();
                return $filenamethumb;
                break;

            case 'posts':
                $img = Image::make(get_setting("img_path_post_tmp") . $fileName);

                $img->resize(get_setting("width_post"), get_setting("height_post"), function ($constraint) {
                    $constraint->aspectRatio();
                    $constraint->upsize();
                });
                //$img->crop(get_setting("width_post"), get_setting("height_post"), 25, 25);

                $img->resizeCanvas(get_setting("width_post"), get_setting("height_post"), 'center', false, '#ffffff');

                $savepath = ($imgsavepath) ? $imgsavepath . $fileName : get_setting("img_path_posts") . $fileName;
                $img->save($savepath);

                $filenamethumb = $img->basename;
                $img->destroy();
                return $filenamethumb;
                break;

            case 'thumb_posts':
                $img = Image::make(get_setting("img_path_post_tmp") . $fileName);

                $img->resize(get_setting("width_thumb_post"), get_setting("height_thumb_post"));

                $img->resizeCanvas(get_setting("width_thumb_post"), get_setting("height_thumb_post"), 'center', false, '#ffffff');

                $savepath = ($imgsavepath) ? $imgsavepath . $fileName : get_setting("img_path_posts_thumb") . $fileName;
                $img->save($savepath);
                $filenamethumb = $img->basename;
                $img->destroy();
                return $filenamethumb;
                break;

            case 'pages':
                $img = Image::make(get_setting("img_path_page_tmp") . $fileName);

                $img->resize($width, $height, function ($constraint) {
                    $constraint->aspectRatio();
                    //$constraint->upsize();
                });

                $savepath = ($imgsavepath) ? $imgsavepath . $fileName : get_setting("img_path_pages") . $fileName;
                $img->save($savepath);

                $filenamethumb = $img->basename;
                $img->destroy();
                return $filenamethumb;
                break;

            case 'thumb_pages':
                $img = Image::make(get_setting("img_path_page_tmp") . $fileName);

                $img->resize($width, $height, function ($constraint) {
                    $constraint->aspectRatio();
                    //$constraint->upsize();
                });

                $savepath = ($imgsavepath) ? $imgsavepath . $fileName : get_setting("img_path_pages_thumb") . $fileName;
                $img->save($savepath);
                $filenamethumb = $img->basename;
                $img->destroy();
                return $filenamethumb;
                break;

            case 'menu':
                $img = Image::make(get_setting("img_path_menu_tmp") . $fileName);

                $img->resize(get_setting("width_menu"), get_setting("height_menu"), function ($constraint) {
                    $constraint->aspectRatio();
                    //$constraint->upsize();
                });
                $img->resizeCanvas(get_setting("width_menu"), get_setting("height_menu"));
                $savepath = ($imgsavepath) ? $imgsavepath . $fileName : get_setting("img_path_menu") . $fileName;
                $img->save($savepath);
                $filenamethumb = $img->basename;
                $img->destroy();
                return $filenamethumb;
                break;

            case 'thumb_menu':
                $img = Image::make(get_setting("img_path_menu_tmp") . $fileName);

                $img->resize(get_setting("width_thumb_menu"), get_setting("height_thumb_menu"), function ($constraint) {
                    $constraint->aspectRatio();
                    //$constraint->upsize();
                });
                $img->resizeCanvas(get_setting("width_thumb_menu"), get_setting("height_thumb_menu"));
                $savepath = ($imgsavepath) ? $imgsavepath . $fileName : get_setting("img_path_menu_thumb") . $fileName;
                $img->save($savepath);
                $filenamethumb = $img->basename;
                $img->destroy();
                return $filenamethumb;
                break;

            case 'application':
                $img = Image::make(get_setting("img_path_application_tmp") . $fileName);

                $img->resize(get_setting("width_application"), get_setting("height_application"), function ($constraint) {
                    $constraint->aspectRatio();
                    //$constraint->upsize();
                });
                $img->resizeCanvas(get_setting("width_application"), get_setting("height_application"));
                $savepath = ($imgsavepath) ? $imgsavepath . $fileName : get_setting("img_path_application") . $fileName;
                $img->save($savepath);
                $filenamethumb = $img->basename;
                $img->destroy();
                return $filenamethumb;
                break;

            case 'thumb_application':
                $img = Image::make(get_setting("img_path_application_tmp") . $fileName);

                $img->resize(get_setting("width_thumb_application"), get_setting("height_thumb_application"), function ($constraint) {
                    $constraint->aspectRatio();
                    //$constraint->upsize();
                });
                $img->resizeCanvas(get_setting("width_thumb_application"), get_setting("height_thumb_application"));
                $savepath = ($imgsavepath) ? $imgsavepath . $fileName : get_setting("img_path_application_thumb") . $fileName;
                $img->save($savepath);
                $filenamethumb = $img->basename;
                $img->destroy();
                return $filenamethumb;
                break;

            case 'adm_application':
                $img = Image::make(get_setting("img_path_application_tmp") . $fileName);

                $img->resize(get_setting("width_adm_application"), get_setting("height_adm_application"), function ($constraint) {
                    $constraint->aspectRatio();
                    //$constraint->upsize();
                });
                $img->resizeCanvas(get_setting("width_adm_application"), get_setting("height_adm_application"));
                $savepath = ($imgsavepath) ? $imgsavepath . $fileName : get_setting("img_path_application_adm") . $fileName;
                $img->save($savepath);
                $filenamethumb = $img->basename;
                $img->destroy();
                return $filenamethumb;
                break;


            case 'product':
                $img = Image::make(get_setting("img_path_product_tmp") . $fileName);

                $img->resize(get_setting("width_product"), get_setting("height_product"), function ($constraint) {
                    $constraint->aspectRatio();
                    //$constraint->upsize();
                });
                $img->resizeCanvas(get_setting("width_product"), get_setting("height_product"));
                $savepath = ($imgsavepath) ? $imgsavepath . $fileName : get_setting("img_path_product") . $fileName;
                $img->save($savepath);
                $filenamethumb = $img->basename;
                $img->destroy();
                return $filenamethumb;
                break;

            case 'thumb_product':
                $img = Image::make(get_setting("img_path_product_tmp") . $fileName);

                $img->resize(get_setting("width_thumb_product"), get_setting("height_thumb_product"), function ($constraint) {
                    $constraint->aspectRatio();
                    //$constraint->upsize();
                });
                $img->resizeCanvas(get_setting("width_thumb_product"), get_setting("height_thumb_product"));
                $savepath = ($imgsavepath) ? $imgsavepath . $fileName : get_setting("img_path_product_thumb") . $fileName;
                $img->save($savepath);
                $filenamethumb = $img->basename;
                $img->destroy();
                return $filenamethumb;
                break;

            case 'adm_product':
                $img = Image::make(get_setting("img_path_product_tmp") . $fileName);

                $img->resize(get_setting("width_adm_product"), get_setting("height_adm_product"), function ($constraint) {
                    $constraint->aspectRatio();
                    //$constraint->upsize();
                });
                $img->resizeCanvas(get_setting("width_adm_product"), get_setting("height_adm_product"));
                $savepath = ($imgsavepath) ? $imgsavepath . $fileName : get_setting("img_path_product_adm") . $fileName;
                $img->save($savepath);
                $filenamethumb = $img->basename;
                $img->destroy();
                return $filenamethumb;
                break;


            case 'banners_ro':
                $img = Image::make(get_setting("img_path_banner") . $fileName);
                $img->fit(get_setting("width_banner"), get_setting("height_banner"), function ($constraint) {
                    $constraint->upsize();
                });
                $savepath = ($imgsavepath) ? $imgsavepath . $fileName : get_setting("img_path_banner") . $fileName;
                $img->save($savepath);
                $filenamethumb = $img->basename;
                $img->destroy();
                return $filenamethumb;
                break;



            default:
                $img = Image::make(get_setting("img_path_default") . $fileName);
                $img->resize(get_setting("width_default"), get_setting("height_default"), function ($constraint) {
                    $constraint->aspectRatio();
                    //$constraint->upsize();
                });
                $img->resizeCanvas(get_setting("width_default"), get_setting("height_default"));
                $savepath = ($imgsavepath) ? $imgsavepath . $fileName : get_setting("img_path_default") . $fileName;
                $img->save($savepath);
                $filenamethumb = $img->basename;
                $img->destroy();
                return $filenamethumb;
                break;
        }

        return $filenamethumb;
    }
}

/**
 * delete old image 
 * 
 * @param array $arr = [
 *          'image_name'        => 'img',
 *          'path'              => get_setting("img_path_td_manuf"),
 *          'file_name'         => 'test.jpg',
 *          
 *          'imagelib'          => true,
 *          'imagelibset'       => [
 *                  'model'  => 'manufacturers'
 *          ],
 * 
 *          'imagelibthumb'     => false,
 *          'imagelibsetthumb'       => [
 *                  'model'  => 'manuf_thumb',
 *          ],
 * 
 *          'deleteoldimage'     => true,
 *          'deleteset'       => [
 *               'result'        => $this->model->GetTable($id),
 *               'fieldname'     => 'img', //name image in db
 *               'path'          => 'upload/img/tecdoc/manufacturers/'];      
 *          ],
 *          
 *  ];
 * @return status & message
 */
if (!function_exists('UploadImg')) {

    function UploadImg($arr)
    {
        $request = \Config\Services::request();

        if (is_array($arr) && count($arr) > 0) {
            if (!empty($arr['image_name'])) {
                /** get file */
                $imageFile = $request->getFile($arr['image_name']);

                if ($imageFile->isValid() && !$imageFile->hasMoved()) {
                    /** delete old image */
                    if ($arr['deleteoldimage']) {
                        $deleteold = DeleteOldImage($arr['deleteset']);
                    }

                    if (!empty($arr['path']) && !empty($arr['file_name'])) {
                        /** image move */
                        $imageFile->move($arr['path'], $arr['file_name']);

                        /** Resize fit imglib if is true*/
                        if ($arr['imagelib']) {
                            if (!empty($arr['imagelibset']['model'])) {
                                $imgName = ImageCreateLib($arr['imagelibset']['model'], $file_name);

                                if (!$imgName) return ['status' => 'error', 'message' => 'ImageCreateLib error'];

                                $response_array = ['status' => 'success', 'message' => '', 'img' => $imgName];
                            } else
                                $response_array = ['status' => 'error', 'message' => 'imagelibset model empty'];
                        }

                        /** Resize fit imglib thumb if is true*/
                        if ($arr['imagelibthumb']) {
                            if (!empty($arr['imagelibsetthumb']['model'])) {
                                $imgName = ImageCreateLib($arr['imagelibsetthumb']['model'], $file_name);

                                if (!$imgName) return ['status' => 'error', 'message' => 'ImageCreateLib thumb error'];

                                $response_array = ['status' => 'success', 'message' => '', 'thumb' => $imgName];
                            } else
                                $response_array = ['status' => 'error', 'message' => 'imagelibset model empty'];
                        }
                    } else
                        $response_array = ['status' => 'error', 'message' => 'Filename or path empty'];
                } else
                    $response_array = ['status' => 'error', 'message' => 'Image has moved or not valid'];
            } else
                $response_array = ['status' => 'error', 'message' => 'No image_name'];
        } else
            $response_array = ['status' => 'error', 'message' => 'No settings'];

        return $response_array;
    }
}

/**
 * delete old image 
 * 
 * @param array $arr [  'result'         => $this->model->GetTable($id),
 *                      'fieldname'      => 'img', //name image in db
 *                      'path'           => 'upload/img/tecdoc/manufacturers/'];
 * @return bolean
 */
if (!function_exists('DeleteOldImage')) {

    function DeleteOldImage($arr)
    {

        if (is_array($arr['result']) && count($arr['result']) > 0) {
            $result = $arr['result'];

            if (!empty($arr['fieldname']) && !empty($arr['path'])) {
                $imgfield = $arr['fieldname'];

                if (file_exists($_SERVER['DOCUMENT_ROOT'] . '/' . $arr['path'] . $result[$imgfield]) && !empty($result[$imgfield]))
                    unlink($_SERVER['DOCUMENT_ROOT'] . '/' . $arr['path'] . $result[$imgfield]);

                return ['status' => 'true'];
            } else
                return ['status' => 'error'];
        } else
            return ['status' => 'error'];
    }
}

if (!function_exists('create_webp')) {
    function create_webp($path, $file_name)
    {
        //$filePath = $_SERVER['DOCUMENT_ROOT'].'/'.$path . $file_name;
        $filePath = get_setting("path_cdn") . '/' . $path . $file_name;

        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $filename = strtolower(pathinfo($filePath, PATHINFO_FILENAME));

        $converted_filename = get_setting("path_cdn") . '/' . $path . $filename . '.webp';

        if ($ext == "webp")
            return ['path' => $converted_filename, 'name' => $filename . '.' . $ext];

        if ($ext == "png" || $ext == "gif" || $ext == "bmp" || $ext == "jpg" || $ext == "jpeg") {
            if ($ext == "png") $new_pic = imagecreatefrompng($filePath);
            if ($ext == "gif") $new_pic = imagecreatefromgif($filePath);
            if ($ext == "bmp") $new_pic = imagecreatefrombmp($filePath);
            if ($ext == "jpg" || $ext == "jpeg") $new_pic = imageCreateFromJpeg($filePath);

            $w = imagesx($new_pic);
            $h = imagesy($new_pic);

            $white = imagecreatetruecolor($w, $h);

            // Creăm un fundal transparent.
            $transparent = imagecolorallocatealpha($white, 0, 0, 0, 127);
            imagefill($white, 0, 0, $transparent);

            // Copiem imaginea originală peste fundalul transparent.
            imagecopy($white, $new_pic, 0, 0, 0, 0, $w, $h);

            // Setăm flag-ul pentru a salva opacitatea alfa.
            imagesavealpha($white, true);

            // Salvăm imaginea finală.
            $new_pic = $white;

            $result = imagewebp($new_pic, $converted_filename, 80);
            imagedestroy($new_pic);

            if (false === $result) {
                return false;
            }

            $ext_webp       = strtolower(pathinfo($converted_filename, PATHINFO_EXTENSION));
            $filename_webp  = strtolower(pathinfo($converted_filename, PATHINFO_FILENAME));

            /** delete old image */
            if (file_exists($filePath))
                unlink($filePath);

            return ['path' => $converted_filename, 'name' => $filename_webp . '.' . $ext_webp];
        }
    }
}
