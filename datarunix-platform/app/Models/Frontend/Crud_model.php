<?php

namespace App\Models\Frontend;

use CodeIgniter\Model;
use stdClass;


//extend from this model to execute basic db operations
class Crud_model extends Model {

    protected $table;
    protected $db;
    protected $builder = null;

    function __construct($table = null, $db = null) {
        $this->db = $db ? $db : db_connect('default');
        //$this->db->query("SET sql_mode = ''");
        $this->use_table($table);
    }

    protected function use_table($table) {
        $db_prefix = $this->db->getPrefix();
        $this->table = $db_prefix . $table;
        $this->builder = $this->db->table($this->table);
    }

    function last_query(){
        $query = $this->db->getLastQuery();
        return (string) $query;
    }

    function get_all_where($where = array(), $limit = 1000000, $offset = 0, $sort_by_field = null) {
        $where = $this->escape_array($where);
        $where_in = get_array_value($where, "where_in");
        if ($where_in) {
            foreach ($where_in as $key => $value) {
                $this->builder->whereIn($key, $value);
            }
            unset($where["where_in"]);
        }
        if ($sort_by_field) {
            $this->builder->orderBy($sort_by_field, 'ASC');
        }
        return $this->builder->getWhere($where, $limit, $offset);
    }

    function escape_array($values = array()) {
        if ($values && is_array($values)) {
            foreach ($values as $key => $value) {
                $values[$key] = ($value && !is_array($value)) ? $this->db->escapeString($value) : $value;
            }
        }
        return $values;
    }
}
