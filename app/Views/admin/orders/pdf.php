<html>
    <head>
        <style type="text/css">
             <?php echo file_get_contents($_SERVER['DOCUMENT_ROOT'].'/public/assets/admin/css/invoices.css');?>
        </style>
    </head>
    <body>
        <table width='100%' class='border_dotted td_full_width_cellpadding_spacing_border' padding='5' border="0">
            <thead>
                <tr>
                    <th align='left' valign='top' colspan="4" class="header_table_left">
                      <img style='max-height:50px; border:none; margin: 0;' src='<?php echo $header['logo']; ?>' />
                    </th>
                    <th colspan="4"></th>
                </tr>
                <tr>
                    <th class="title" colspan="8"><?php echo $header['title']; ?></th>
                </tr>
                <tr>
                    <th class='center white-background' colspan="8">
                        <?php echo $header['series_number_and_date']; ?>
                    </th>
                </tr>
                <tr>
                     <th align='left' colspan="4">

                        <table border="0" class="header_table_left">
                            <tr>
                                 <td width="20%"><?php echo l('a-invoice-supplier'); ?>: </td>
                                 <td width="80%" class="bold"><?php echo $header['invoice_supplier_name']; ?></td>
                            </tr>
                            <tr>
                                 <td width="20%"><?php echo l('a-invoice-company-social-center'); ?>: </td>
                                 <td width="80%" class="bold"><?php echo $header['invoice_supplier_social_center']; ?></td>
                            </tr>
                            <tr>
                                 <td width="20%"><?php echo l('a-invoice-company-tax-code'); ?>: </td>
                                 <td width="80%" class="bold"><?php echo $header['invoice_supplier_tax_code']; ?></td>
                            </tr>
                            <tr>
                                <td width="20%"><?php echo l('a-invoice-company-trade-register'); ?>: </td>
                                <td width="80%" class="bold"><?php echo $header['invoice_supplier_trade_register']; ?></td>
                            </tr>
                            <tr>
                                <td width="20%"><?php echo l('a-invoive-company-iban'); ?>: </td>
                                <td width="80%" class="bold"><?php echo $header['invoice_supplier_iban']; ?></td>
                            </tr>
                            <tr>
                                <td width="20%"><?php echo l('a-invoice-company-bank'); ?>: </td>
                                <td width="80%" class="bold"><?php echo $header['invoice_supplier_bank']; ?></td>
                            </tr>
                            <?php if(!empty($header['invoice_supplier_social_capital'])) { ?>
                            <tr>
                                <td width="20%"><?php echo l('a-invoice_company-social-capital'); ?>: </td>
                                <td width="80%" class="bold"><?php echo $header['invoice_supplier_social_capital']; ?></td>
                            </tr>
                            <?php } ?>
                            <tr>
                                <td width="20%"><?php echo l('a-invoice-company-phone'); ?>: </td>
                                <td width="80%" class="bold"><?php echo $header['invoice_supplier_phone']; ?></td>
                            </tr>
                            <tr>
                                <td width="20%"><?php echo l('a-invoice-company-email'); ?>: </td>
                                <td width="80%" class="bold"><?php echo $header['invoice_supplier_email']; ?></td>
                            </tr>
                        </table>

                     </th>

                     <th align='left' colspan="4" valign="top">
                         <table border="0" width="100%">
                            <?php if ($header['invoice_type'] == 'individual') { ?>
                                  <tr>
                                     <td width="20%"><?php echo l('a-invoice-customer'); ?>: </td>
                                     <td width="80%" class="bold"><?php echo $header['invoice_customer_name']; ?></td>
                                  </tr>

                             <?php } ?>

                             <?php if ($header['invoice_type'] == 'legal') { ?>

                                 <tr>
                                     <td width="20%"><?php echo l('a-invoice-customer'); ?>: </td>
                                     <td width="80%" class="bold"><?php echo $header['invoice_customer_company_name']; ?></td>
                                 </tr>
                                 <tr>
                                     <td width="20%"><?php echo l('a-invoice-customer-company-trade-register'); ?>: </td>
                                     <td width="80%" class="bold"><?php echo $header['invoice_customer_company_trade_register']; ?></td>
                                 </tr>
                                 <tr>
                                     <td width="20%"><?php echo l('a-invoice-customer-company-tax-code'); ?>: </td>
                                     <td width="80%" class="bold"><?php echo $header['invoice_customer_company_tax_code']; ?></td>
                                 </tr>

                             <?php } ?>
                             <tr>
                                 <td width="20%"><?php echo l('a-invoice-customer-address'); ?>: </td>
                                 <td width="80%" class="bold"><?php echo $header['invoice_customer_address']; ?></td>
                             </tr>

                             <?php if ($header['invoice_type'] == 'legal') { ?>

                                 <?php if(!empty($header['invoice_customer_company_iban'])) { ?>
                                     <tr>
                                         <td width="20%"><?php echo l('a-invoive-company-iban'); ?>: </td>
                                         <td width="80%" class="bold"><?php echo $header['invoice_customer_company_iban']; ?></td>
                                     </tr>
                                 <?php } ?>

                                 <?php if(!empty($header['invoice_customer_company_bank'])) { ?>
                                     <tr>
                                         <td width="20%"><?php echo l('a-invoice-company-bank'); ?>: </td>
                                         <td width="80%" class="bold"><?php echo $header['invoice_customer_company_bank']; ?></td>
                                     </tr>
                                 <?php } ?>

                             <?php } ?>

                             <tr>
                                 <td width="20%"><?php echo l('a-invoice-customer-phone'); ?>: </td>
                                 <td width="80%" class="bold"><?php echo $header['invoice_customer_phone']; ?></td>
                             </tr>

                        </table>
                     </th>
                </tr>
                <tr>
                    <th class='center white-background' colspan="8">
                        <?php echo $header['vat_message']; ?>
                    </th>
                </tr>
     
            </thead>

            <tbody>

                  <tr>
                      <th class='border-T border-R center white-background lh1 width4 font_size11' valign='middle' nowrap><?php echo l('a-invoice-line-id'); ?></th>
                      <th class='border-T border-R center white-background lh1 width42 font_size11' valign='middle' nowrap><?php echo html_entity_decode(l('a-invoice-line-name-and-services')); ?></th>
                      <th class='border-T border-R center white-background lh1 width9 font_size11' valign='middle' nowrap><?php echo l('a-invoice-line-unit'); ?></th>
                      <th class='border-T border-R center white-background lh1 width9 font_size11' valign='middle' nowrap><?php echo l('a-invoice-line-amount'); ?></th>
                      <th class='border-T border-R center white-background lh1 width10 font_size11' valign='middle' nowrap><?php echo html_entity_decode(l('a-invoice-line-unit-price-without-vat')); ?></th>
                      <th class='border-T border-R center white-background lh1 width9 font_size11' valign='middle' nowrap><?php echo html_entity_decode(l('a-invoice-line-value')); ?></th>
                      <th class='border-T border-R center white-background lh1 width9 font_size11' valign='middle' nowrap><?php echo html_entity_decode(l('a-invoice-line-value-vat')); ?></th>
                      <th class='border-T center white-background lh1 width9 font_size11' valign='middle' nowrap><?php echo html_entity_decode(l('a-invoice-line-value-with-vat')); ?></th>
                  </tr>
                  <tr>
                      <td class='border-T border-R center width4'>0</td>
                      <td class='border-T border-R width42 center'>1</td>
                      <td class='border-T border-R width9 center'>2</td>
                      <td class='border-T border-R width9 center'>3</td>
                      <td class='border-T border-R width10 center'>4</td>
                      <td class='border-T border-R width9 center'>5(3x4)</td>
                      <td class='border-T border-R width9 center'>6</td>
                      <td class='border-T center width9'>7(5+6)</td>
                  </tr>
                  <?php foreach ($lines as $line) { ?>
                      <tr>
                          <td class='border-T border-R center width4'><?php echo $line['index']; ?></td>
                          <td class='border-T border-R width42 left'><?php echo $line['product_name']; ?></td>
                          <td class='border-T border-R width9 center'><?php echo $line['unit_measure']; ?></td>
                          <td class='border-T border-R width9 center'><?php echo $line['quantity']; ?></td>
                          <td class='border-T border-R width10 right'><?php echo $line['unit_price_without_vat']; ?></td>
                          <td class='border-T border-R width9 right'><?php echo $line['total_price_without_vat']; ?></td>
                          <td class='border-T border-R width9 right'><?php echo $line['vatValue']; ?></td>
                          <td class='border-T right width9'><?php echo $line['total_price_with_vat']; ?></td>
                      </tr>
                  <?php } ?>
                  <tr>
                      <td class="border-T lh2 width100 left" colspan='8'>
                          <?php echo l('a-invoice-law-text'); ?>
                      </td>
                  </tr>
                  <tr>
                      <td class='border-T corner left' style='vertical-align: top;' rowspan='2' colspan='2'>
                          <?php echo l('a-invoice-stamp-and-signature'); ?>
                      </td>
                      <td class='border-T corner left' style='vertical-align: top;' rowspan='2' colspan='3'>
                          <p><small><?php echo l('a-invoice-name-delegate'); ?>: <b></b></small><p>
                          <p><small><?php echo l('a-invoice-identity-card'); ?>: <b> </b></small><p>
                          <p><small><?php echo l('a-invoice-date-and-signature'); ?>: ................................................................</small><p>
                      </td>
                      <td class='border-T corner right'><?php echo $total['total_invoice_without_vat']; ?></td>
                      <td class='border-T corner right'><?php echo $total['total_invoice_vat']; ?></td>
                      <td class='border-T right'><?php echo $total['total_invoice']; ?></td>

                  </tr>
                  <tr>
                      <td class='border-T corner lh1 left' style='vertical-align: top;'>
                          <small>
                              <?php echo l('a-invoice-signature-of-receipt'); ?>
                          </small>
                      </td>
                      <td class='border-T left' style='vertical-align: top;' colspan='2'>
                          <table style='width: 100%;'>
                              <tr>
                                  <td class='left lh1'>
                                      <small>
                                          <?php echo l('a-invoice-total-payment'); ?>
                                      </small>
                                  </td>
                                  <td class='right lh1'>
                                      <h3>
                                          <?php echo $total['total_invoice']; ?>
                                      </h3>
                                  </td>
                              </tr>
                          </table>
                      </td>
                  </tr>
            </tbody>
</table>


