<?php

/**
 * Limit
 */
if (!function_exists('dt_limit')) {
    function dt_limit($get)
    {
        $sLimit = "";
        if (isset($get['iDisplayStart']) && $get['iDisplayLength'] != '-1') {
            $sLimit = "LIMIT " . intval($get['iDisplayStart']) . ", " .
                intval($get['iDisplayLength']);
        }
        return $sLimit;
    }
}

/**
 * Order
 */
if (!function_exists('dt_order')) {
    function dt_order($get, $aColumns, $ord = '')
    {
        $sOrder = ($ord != '') ? "ORDER BY  $ord " : "";
        if (isset($get['iSortCol_0']) && $get['iSortCol_0'] > 0) {
            $sOrder = "ORDER BY  ";

            for ($i = 0; $i < intval($get['iSortingCols']); $i++) {
                if ($get['bSortable_' . intval($get['iSortCol_' . $i])] == "true") {
                    $sOrder .= $aColumns[intval($get['iSortCol_' . $i])] . "
                    " . ($get['sSortDir_' . $i] === 'asc' ? 'asc' : 'desc') . ", ";
                }
            }

            $sOrder = substr_replace($sOrder, "", -2);
            if ($sOrder == "ORDER BY") {
                $sOrder = "";
            }
        }
        return $sOrder;
    }
}

/**
 * Where filter
 */
if (!function_exists('dt_where')) {
    function dt_where($get, $aColumns, $where = '')
    {
        $db = db_connect('default');
        $sWhere = (!empty($where) && $where != '') ? "WHERE (" . $where . ") " : "WHERE (1='1') ";
        if (isset($get['sSearch']) && $get['sSearch'] != "") {
            $sWhere = (!empty($where) && $where != '') ? "WHERE ((" . $where . ") AND (" : "WHERE ((1='1') AND (";
            for ($i = 0; $i < count($aColumns); $i++) {
                if (isset($get['bSearchable_' . $i]) && $get['bSearchable_' . $i] == "true") {
                    $sWhere .= $aColumns[$i] . " LIKE '%" . $db->escapeString($get['sSearch']) . "%' OR ";
                }
            }
            $sWhere = substr_replace($sWhere, "", -3);
            $sWhere .= '))';
        }

        for ($i = 0; $i < count($aColumns); $i++) {
            if (isset($get['bSearchable_' . $i]) && $get['bSearchable_' . $i] == "true" && $get['sSearch_' . $i] != '') {
                if ($sWhere == "") {
                    $sWhere = "WHERE ";
                } else {
                    $sWhere .= " AND ";
                }
                $sWhere .= $aColumns[$i] . " LIKE '%" . $db->escapeString($get['sSearch_' . $i]) . "%' ";
            }
        }

        return $sWhere;
    }
}

/**
 * Output
 */
if (!function_exists('dt_output')) {
    function dt_output($sQuery, $get, $iFilteredTotal = null, $iTotal = null)
    {
        $db = db_connect('default');

        $rResultFilterTotal = $db->query($sQuery);

        if ($iFilteredTotal === null) {
            $rResultFilterTotal = $db->query($sQuery);
            $aResultFilterTotal = $rResultFilterTotal->getNumRows();
            $iFilteredTotal = $aResultFilterTotal;
        }

        if ($iTotal === null) {
            $rResultTotal = $db->query($sQuery);
            $aResultTotal = $rResultTotal->getNumRows();
            $iTotal = $aResultTotal;
        }

        /** Output **/
        $output = [
            "sEcho"                 => intval($get['sEcho']),
            "iTotalRecords"         => $iTotal,
            "iTotalDisplayRecords"  => $iFilteredTotal,
            "aaData"                => []
        ];

        return $output;
    }
}

/**
 * "Ultimul backup" cell of the license lists: date + how long ago (sorting is done in SQL on the raw date).
 */
if (!function_exists('dt_last_backup')) {
    function dt_last_backup($value)
    {
        if (empty($value)) {
            return '<span class="text-muted">-</span>';
        }
        $ts = strtotime($value);
        $days = (int)floor((strtotime(date('Y-m-d')) - strtotime(date('Y-m-d', $ts))) / 86400);
        $ago = $days <= 0 ? l('a-today') : ($days === 1 ? l('a-yesterday') : $days . ' ' . l('a-days-ago'));
        return date('d.m.Y H:i', $ts) . '<br><small class="text-muted">' . $ago . '</small>';
    }
}

/**
 * License lists ("Licențe și aplicații" and the customer details): days left + license status cells.
 * A trial (license_type = trial) shows "Trial" instead of "Valid"; an ended one is "Expirat" like any other.
 * Returns [daysLeftHtml, statusHtml].
 */
if (!function_exists('dt_license_cells')) {
    function dt_license_cells(array $r): array
    {
        if (!empty($r['unlimited']) && (int)$r['unlimited'] === 1) {
            return ['<span class="active-box">∞</span>', '<span class="active-box">' . l('a-valid') . '</span>'];
        }
        if (empty($r['enddate'])) {
            return ['', '<span class="red-box">' . l('a-expired') . '</span>'];
        }
        $days = (int)(new \DateTime(date('Y-m-d')))->diff(new \DateTime(date('Y-m-d', strtotime($r['enddate']))))->format('%r%a');
        if ($days < 0) {
            $status = '<span class="red-box">' . l('a-expired') . '</span>';
        } elseif (($r['license_type'] ?? '') === 'trial') {
            $status = '<span class="trial-box">' . l('a-license-type-trial') . '</span>';
        } elseif ($days < 30) {
            $status = '<span class="warning-box">' . l('a-valid') . '</span>';
        } else {
            $status = '<span class="active-box">' . l('a-valid') . '</span>';
        }
        return [(string)$days, $status];
    }
}

/** Product cell of the license lists: "START" + a TRIAL tag for trial licenses. */
if (!function_exists('dt_license_product')) {
    function dt_license_product(array $r): string
    {
        $name = esc((string)($r['product_name'] ?? ''));
        return ($r['license_type'] ?? '') === 'trial' ? $name . ' <span class="trial-tag">' . l('a-trial-tag') . '</span>' : $name;
    }
}

/** SQL condition of the "Status licență" filter (valid / warning / expired / trial). Paid licenses only for valid / warning. */
if (!function_exists('dt_license_status_condition')) {
    function dt_license_status_condition(?string $value): string
    {
        switch ((string)$value) {
            case 'expired':
                return ' AND cha.unlimited <> "1" AND cha.enddate IS NOT NULL AND DATE(cha.enddate) < CURDATE()';
            case 'warning':
                return ' AND cha.license_type <> "trial" AND cha.unlimited <> "1" AND cha.enddate IS NOT NULL'
                    . ' AND DATE(cha.enddate) >= CURDATE() AND DATEDIFF(DATE(cha.enddate), CURDATE()) < 30';
            case 'valid':
                return ' AND cha.license_type <> "trial" AND (cha.unlimited = "1" OR (cha.enddate IS NOT NULL'
                    . ' AND DATE(cha.enddate) >= CURDATE() AND DATEDIFF(DATE(cha.enddate), CURDATE()) >= 30))';
            case 'trial':
                return ' AND cha.license_type = "trial" AND cha.enddate IS NOT NULL AND DATE(cha.enddate) >= CURDATE()';
            default:
                return '';
        }
    }
}
