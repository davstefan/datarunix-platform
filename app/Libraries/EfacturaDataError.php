<?php

namespace App\Libraries;

/**
 * Missing or wrong invoice data for e-Factura. Carries a dictionary key and its values; the caller turns it into
 * text (Dict::t): EfacturaXml itself has no database.
 */
class EfacturaDataError extends \InvalidArgumentException
{
    public string $key;
    public array $vars;

    public function __construct(string $key, array $vars = [])
    {
        $this->key = $key;
        $this->vars = $vars;
        parent::__construct($key . ($vars ? ' ' . json_encode($vars, JSON_UNESCAPED_UNICODE) : ''));
    }

    /** The message for the admin; "who" (supplier / customer) is a dictionary key too */
    public function text(): string
    {
        $vars = $this->vars;
        if (isset($vars['who'])) {
            $vars['who'] = Dict::t($vars['who']);
        }
        return Dict::t($this->key, $vars);
    }
}
