<?php

namespace App\Models\Frontend;

class Emails_model extends Crud_model
{

  protected $table = null;

  function __construct()
  {
    $this->table = 'template_email';
    parent::__construct($this->table);
  }


  function GetEmailTemplate($template_name)
  {
    $query = $this->db->query("SELECT te.*, tei.* 
                                        FROM template_email as te
                                        LEFT JOIN template_email_info as tei ON tei.template_id = te.template_id AND tei.language = '" . get_setting('app_language') . "'
                                        WHERE te.template_name = '" . $template_name . "'");
    $db_error = $this->db->error();
    if ($db_error['code'] > 0) return $this->db->error();
    else return $query->getRowArray();
  }

  function GetEmailTemplateByLanguage($template_name, $language)
  {
    $query = $this->db->query("SELECT te.*, tei.* 
                                        FROM template_email as te
                                        LEFT JOIN template_email_info as tei ON tei.template_id = te.template_id AND tei.language = '" . $language . "'
                                        WHERE te.template_name = '" . $template_name . "'");
    $db_error = $this->db->error();
    if ($db_error['code'] > 0) return $this->db->error();
    else return $query->getRowArray();
  }


  function SendMailActivationAccount($customer_id, $data)
  {

    $email = \Config\Services::email();

    $email_template = $this->GetEmailTemplate('email_activate_account');

    $to = $data['email'];
    $subject = $email_template['template_subject'];
    $message_template = $email_template['template_content'];

    $email_settings = get_setting('email_' . get_setting('app_language'));

    $email->setTo($to);
    $email->setFrom($email_settings['from_email'], $email_settings['from_name']);


    $activation_link = site_url('customer/activation/?id=' . encrypt_ids(array('customer_id' => $customer_id)));

    $message_array = array(
      'CustomerName'    => $data['name'],
      'Email'           => $data['email'],
      'Password'        => $data['password'],
      'ActivationLink'  => $activation_link
    );

    $content_message = parse_text($message_template, $message_array);

    $head_message = view('frontend/' . get_setting('app_theme') . '/emails/head', array());
    $footer_message = view('frontend/' . get_setting('app_theme') . '/emails/footer', array());

    $message = $head_message . $content_message . $footer_message;

    $email->setSubject($subject);
    $email->setMessage($message);
    if ($email->send()) {
      $response_array = array('error' => 0, 'error_message' => '');
    } else {
      $printDebugger = $email->printDebugger(['headers']);
      $response_array = array('error' => 1, 'error_message' => $printDebugger);
    }

    return $response_array;
  }


  function SendMailResetPassword($data)
  {

    $email = \Config\Services::email();

    $email_template = $this->GetEmailTemplate('email_reset_password');

    $to = $data['email'];
    $subject = $email_template['template_subject'];
    $message_template = $email_template['template_content'];

    $email_settings = get_setting('email_' . get_setting('app_language'));

    $email->setTo($to);
    $email->setFrom($email_settings['from_email'], $email_settings['from_name']);


    // one reset, 24 hours (App\Libraries\PasswordReset)
    $pw_row = $this->db->table('customers')->select('password')->where('customer_id', (int)$data['customer_id'])->get()->getRowArray();
    $reset_link = site_url('customer/resetpassword/?id=' . \App\Libraries\PasswordReset::token((int)$data['customer_id'], $pw_row['password'] ?? null));

    $message_array = array(
      'CustomerName'    => $data['name'],
      'Email'           => $data['email'],
      'ResetLink'       => $reset_link
    );

    $content_message = parse_text($message_template, $message_array);

    $head_message = view('frontend/' . get_setting('app_theme') . '/emails/head', array());
    $footer_message = view('frontend/' . get_setting('app_theme') . '/emails/footer', array());

    $message = $head_message . $content_message . $footer_message;

    $email->setSubject($subject);
    $email->setMessage($message);
    if ($email->send()) {
      $response_array = array('error' => 0, 'error_message' => '');
    } else {
      $printDebugger = $email->printDebugger(['headers']);
      $response_array = array('error' => 1, 'error_message' => $printDebugger);
    }

    return $response_array;
  }



  function SendMailRequest($data)
  {

    $email = \Config\Services::email();

    $email_template = $this->GetEmailTemplate('email_request_offer');

    $subject = $email_template['template_subject'];
    $message_template = $email_template['template_content'];

    $email_settings = get_setting('email_' . get_setting('app_language'));

    $email->setTo($email_settings['to_email']);
    $email->setFrom($email_settings['from_email'], $email_settings['from_name']);


    $product = get_product_info($data['product_id'], $data['type']);

    $message_array = array(
      'CustomerName'    => $data['name'],
      'CustomerEmail'   => $data['email'],
      'CustomerPhone'   => $data['phone'],
      'Message'         => $data['message'],
      'ProductName'     => $product['name'],
      'ProductUrl'      => $product['url'],
    );

    $content_message = parse_text($message_template, $message_array);

    $head_message = view('frontend/' . get_setting('app_theme') . '/emails/head', array());
    $footer_message = view('frontend/' . get_setting('app_theme') . '/emails/footer', array());

    $message = $head_message . $content_message . $footer_message;

    $email->setSubject($subject);
    $email->setMessage($message);
    if ($email->send()) {
      $response_array = array('error' => 0, 'error_message' => '');
    } else {
      $printDebugger = $email->printDebugger(['headers']);
      $response_array = array('error' => 1, 'error_message' => $printDebugger);
    }

    return $response_array;
  }


  function SendMailContact($data)
  {

    $email = \Config\Services::email();

    $email_template = $this->GetEmailTemplate('email_contact_message');

    $subject = $email_template['template_subject'];
    $message_template = $email_template['template_content'];

    $email_settings = get_setting('email_' . get_setting('app_language'));

    $email->setTo($email_settings['to_email']);
    $email->setFrom($email_settings['from_email'], $email_settings['from_name']);


    // name/email/phone already HTML-escaped by post_sanitize(); the message is escaped here, line breaks kept
    $message_array = array(
      // the company (contact form field "Companie") goes on the name line; the e-mail template stays as it is
      'CustomerName'    => $data['name'] . (!empty($data['company']) ? ', ' . $data['company'] : ''),
      'CustomerEmail'   => $data['email'],
      'CustomerPhone'   => $data['phone'],
      'Message'         => nl2br(esc((string)$data['message'])),
      'Topic'           => esc($data['topic'] ?? ''),
    );

    // the subject chosen in the form ("Despre ce e vorba?") at the end of the e-mail subject
    if (!empty($data['topic'])) {
      $subject .= ' | ' . $data['topic'];
    }
    // "Reply" in the mail client goes to the visitor
    if (filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
      $email->setReplyTo($data['email']);
    }

    $content_message = parse_text($message_template, $message_array);

    $head_message = view('frontend/' . get_setting('app_theme') . '/emails/head', array());
    $footer_message = view('frontend/' . get_setting('app_theme') . '/emails/footer', array());

    $message = $head_message . $content_message . $footer_message;

    $email->setSubject($subject);
    $email->setMessage($message);
    if ($email->send()) {
      $response_array = array('error' => 0, 'error_message' => '');
    } else {
      $printDebugger = $email->printDebugger(['headers']);
      $response_array = array('error' => 1, 'error_message' => $printDebugger);
    }

    return $response_array;
  }



  function SendMailStartTrial($data)
  {
    $email_settings = get_setting('email_' . get_setting('app_language'));
    $head_message   = view('frontend/' . get_setting('app_theme') . '/emails/head', array());
    $footer_message = view('frontend/' . get_setting('app_theme') . '/emails/footer', array());

    $message_array = array(
      'CompanyName'    => $data['company_name'],
      'CUI'            => $data['cui'],
      'CustomerEmail'  => $data['email'],
      'CustomerPhone'  => $data['phone'],
      'Representative' => $data['representative'],
    );

    // Mail to admin
    $admin_template = $this->GetEmailTemplateByLanguage('email_start_trial_admin', get_setting('app_language'));
    $admin_content  = parse_text($admin_template['template_content'], $message_array);

    $email = \Config\Services::email();
    $email->setTo($email_settings['to_email']);
    $email->setFrom($email_settings['from_email'], $email_settings['from_name']);
    $email->setSubject(parse_text($admin_template['template_subject'], $message_array));
    $email->setMessage($head_message . $admin_content . $footer_message);
    $email->send();
    $email->clear();

    // Mail to customer
    $customer_template = $this->GetEmailTemplateByLanguage('email_start_trial_customer', get_setting('app_language'));
    $customer_content  = parse_text($customer_template['template_content'], $message_array);

    $email->setTo($data['email']);
    $email->setFrom($email_settings['from_email'], $email_settings['from_name']);
    $email->setSubject($customer_template['template_subject']);
    $email->setMessage($head_message . $customer_content . $footer_message);

    if ($email->send()) {
      return array('error' => 0, 'error_message' => '');
    } else {
      return array('error' => 1, 'error_message' => $email->printDebugger(['headers']));
    }
  }


  function SendMailOrderToCustomer($order, $orders_lines)
  {

    $email = \Config\Services::email();

    $email_template = $this->GetEmailTemplate('email_new_order_customer');

    $subject = $email_template['template_subject'];
    $message_template = $email_template['template_content'];

    $email_settings = get_setting('email_' . get_setting('app_language'));


    #echo '<pre>';print_r($order);echo '</pre>';//exit;
    #echo '<pre>';print_r($orders_lines);echo '</pre>';//exit;


    $email->setTo($order['customer_email']);
    $email->setFrom($email_settings['from_email'], $email_settings['from_name']);


    $products_template = '<!--start-html--><table style="border:1px solid #eaeaea;font-size:12px" width="100%" cellspacing="0" cellpadding="5" border="0">
                          					<thead>
                          						<tr>
                          							<th bgcolor="#EAEAEA" align="left">' . l('f-image') . '</th>
                          							<th bgcolor="#EAEAEA" align="left">' . l('f-product-name') . '</th>
                          							<th bgcolor="#EAEAEA" align="left">' . l('f-quantity') . '</th>
                          							<th bgcolor="#EAEAEA" align="right">' . l('f-product-unit-price') . '</th>
                                        <th bgcolor="#EAEAEA" align="right">' . l('f-product-total-price') . '</th>
                          						</tr>
                          					</thead>
                           					<tbody>';
    foreach ($orders_lines['products'] as $product) :
      $products_template .= '<!-- PRODUS -->
                           						<tr>
                           							<td style="border-bottom:1px dotted #cccccc;" valign="top" align="left" width="60"><img src="' . $product['img'] . '" width="60" height="60" alt="' . $product['product_name'] . '"></td>
                           							<td style="border-bottom:1px dotted #cccccc;" valign="top" align="left">
                          								<a rel="nofollow" target="_blank" href="' . $product['product_url'] . '" style="text-decoration:none;color:#C7000C"><strong>' . $product['product_name'] . '</strong></a>
                          							</td>
                          							<td style="border-bottom:1px dotted #cccccc;" valign="top" align="left">' . $product['quantity'] . ' buc</td>
                          							<td style="border-bottom:1px dotted #cccccc;" valign="top" align="left">' . $product['unit_price'] . ' ' . get_setting('app_currency') . '</td>
                          							<td style="border-bottom:1px dotted #cccccc;" valign="top" align="right">' . $product['total_price'] . ' ' . get_setting('app_currency') . '</td>
                          						</tr>
                          						<!-- /PRODUS -->';
    endforeach;



    $products_template .= '<tr>
                           							<td colspan="4" align="right" style="font-size:14px"><strong>' . l('f-subtotal') . '</strong></td>
                          							<td align="right" style="font-size:14px"><strong>' . $orders_lines['total_products'] . ' ' . get_setting('app_currency') . '</strong></td>
                           						</tr>
                                      <tr>
                           							<td colspan="4" align="right" style="font-size:14px"><strong>' . l('f-shipping-cost') . '</strong></td>
                          							<td align="right" style="font-size:14px"><strong>' . $orders_lines['shipping_cost'] . ' ' . get_setting('app_currency') . '</strong></td>
                           						</tr>
                                      <tr>
                           							<td colspan="4" align="right" style="font-size:14px"><strong>' . l('f-total') . '</strong></td>
                          							<td align="right" style="font-size:14px"><strong>' . $orders_lines['order_total'] . ' ' . get_setting('app_currency') . '</strong></td>
                           						</tr>
                          					</tbody>
                          				</table><!--end-html-->';
    $message_array = array(
      'CustomerName'    => $order['customer_name'],
      'OrderReference'  => $order['order_head_id'],
      'OrderLink'       => site_url('account/order/?id=' . encrypt_id($order['order_head_id'])),
      'OrderDate'       => custom_datetime_format($order['order_date']),
      'Products'        => $products_template
    );

    $content_message = parse_html($message_template, $message_array);

    $head_message = view('frontend/' . get_setting('app_theme') . '/emails/head', array());
    $footer_message = view('frontend/' . get_setting('app_theme') . '/emails/footer', array());

    $message = $head_message . $content_message . $footer_message;

    $email->setSubject($subject);
    $email->setMessage($message);
    if ($email->send()) {
      $response_array = array('error' => 0, 'error_message' => '');
    } else {
      $printDebugger = $email->printDebugger(['headers']);
      $response_array = array('error' => 1, 'error_message' => $printDebugger);
    }

    return $response_array;
  }


  function SendMailOrderToAdmin($order, $orders_lines)
  {

    $email = \Config\Services::email();

    $email_template = $this->GetEmailTemplate('email_new_order_admin');

    $subject = $email_template['template_subject'];
    $message_template = $email_template['template_content'];

    $email_settings = get_setting('email_' . get_setting('app_language'));


    #echo '<pre>';print_r($order);echo '</pre>';//exit;
    #echo '<pre>';print_r($orders_lines);echo '</pre>';//exit;


    $email->setTo($email_settings['to_email']);
    $email->setFrom($email_settings['from_email'], $email_settings['from_name']);


    $products_template = '<!--start-html--><table style="border:1px solid #eaeaea;font-size:12px" width="100%" cellspacing="0" cellpadding="5" border="0">
                          					<thead>
                          						<tr>
                          							<th bgcolor="#EAEAEA" align="left">' . l('f-image') . '</th>
                          							<th bgcolor="#EAEAEA" align="left">' . l('f-product-name') . '</th>
                          							<th bgcolor="#EAEAEA" align="left">' . l('f-quantity') . '</th>
                          							<th bgcolor="#EAEAEA" align="right">' . l('f-product-unit-price') . '</th>
                                        <th bgcolor="#EAEAEA" align="right">' . l('f-product-total-price') . '</th>
                          						</tr>
                          					</thead>
                           					<tbody>';
    foreach ($orders_lines['products'] as $product) :
      $products_template .= '<!-- PRODUS -->
                           						<tr>
                           							<td style="border-bottom:1px dotted #cccccc;" valign="top" align="left" width="60"><img src="' . $product['img'] . '" width="60" height="60" alt="' . $product['product_name'] . '"></td>
                           							<td style="border-bottom:1px dotted #cccccc;" valign="top" align="left">
                          								<a rel="nofollow" target="_blank" href="' . $product['product_url'] . '" style="text-decoration:none;color:#C7000C"><strong>' . $product['product_name'] . '</strong></a>
                          							</td>
                          							<td style="border-bottom:1px dotted #cccccc;" valign="top" align="left">' . $product['quantity'] . ' buc</td>
                          							<td style="border-bottom:1px dotted #cccccc;" valign="top" align="left">' . $product['unit_price'] . ' ' . get_setting('app_currency') . '</td>
                          							<td style="border-bottom:1px dotted #cccccc;" valign="top" align="right">' . $product['total_price'] . ' ' . get_setting('app_currency') . '</td>
                          						</tr>
                          						<!-- /PRODUS -->';
    endforeach;



    $products_template .= '<tr>
                           							<td colspan="4" align="right" style="font-size:14px"><strong>' . l('f-subtotal') . '</strong></td>
                          							<td align="right" style="font-size:14px"><strong>' . $orders_lines['total_products'] . ' ' . get_setting('app_currency') . '</strong></td>
                           						</tr>
                                      <tr>
                           							<td colspan="4" align="right" style="font-size:14px"><strong>' . l('f-shipping-cost') . '</strong></td>
                          							<td align="right" style="font-size:14px"><strong>' . $orders_lines['shipping_cost'] . ' ' . get_setting('app_currency') . '</strong></td>
                           						</tr>
                                      <tr>
                           							<td colspan="4" align="right" style="font-size:14px"><strong>' . l('f-total') . '</strong></td>
                          							<td align="right" style="font-size:14px"><strong>' . $orders_lines['order_total'] . ' ' . get_setting('app_currency') . '</strong></td>
                           						</tr>
                          					</tbody>
                          				</table><!--end-html-->';
    $message_array = array(
      'CustomerName'    => $order['customer_name'],
      'OrderReference'  => $order['order_head_id'],
      'OrderLink'       => site_url('account/order/?id=' . encrypt_id($order['order_head_id'])),
      'OrderDate'       => custom_datetime_format($order['order_date']),
      'Products'        => $products_template
    );

    $content_message = parse_html($message_template, $message_array);

    //echo '<pre>';print_R($content_message);echo '</pre>';
    //exit;


    $head_message = view('frontend/' . get_setting('app_theme') . '/emails/head', array());
    $footer_message = view('frontend/' . get_setting('app_theme') . '/emails/footer', array());

    $message = $head_message . $content_message . $footer_message;

    $email->setSubject($subject);
    $email->setMessage($message);
    if ($email->send()) {
      $response_array = array('error' => 0, 'error_message' => '');
    } else {
      $printDebugger = $email->printDebugger(['headers']);
      $response_array = array('error' => 1, 'error_message' => $printDebugger);
    }

    return $response_array;
  }
}
