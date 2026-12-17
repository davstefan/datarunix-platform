<?php

/**
 * --------------------------------------------------------------------
 * CODEIGNITER 4 - CI4 Breadcrumbs
 * --------------------------------------------------------------------
 *
 * This content is released under the MIT License (MIT)
 *
 * @package    CI4 Breadcrumbs
 * @author     GeekLabs - Lee Skelding 
 * @license    https://opensource.org/licenses/MIT	MIT License
 * @link       https://github.com/GeekLabsUK/CI4-Breadcrumbs
 * @since      Version 2.0
 * 
 */

namespace App\Libraries;

//use CodeIgniter\HTTP\URI;

class Breadcrumb
{

    private $breadcrumbs = array();
    private $tags;

    public function __construct()
    {
        $this->URI = service('uri');

        // SHOULD THE LAST BREADCRUMB BE A CLICKABLE LINK? iF SO SET TO TRUE
        $this->clickable = true;

        // create our bootstrap html elements
        $this->tags['navopen']  = "";
        $this->tags['navclose'] = "";
        $this->tags['olopen']   = "<ol class=\"breadcrumb mb-3 flex-nowrap flex-xl-wrap overflow-auto overflow-xl-visble\" itemscope itemtype=\"http://schema.org/BreadcrumbList\">";
        $this->tags['olclose']  = "</ol>";
        $this->tags['liopenfirst']   = "<li class=\"breadcrumb-item flex-shrink-0 flex-xl-shrink-1\" itemprop=\"itemListElement\" itemscope itemtype=\"http://schema.org/ListItem\">";
        $this->tags['liclosefirst']  = "</li>";
        $this->tags['liopen']   = "<li class=\"breadcrumb-item flex-shrink-0 flex-xl-shrink-1\" itemprop=\"itemListElement\" itemscope itemtype=\"http://schema.org/ListItem\">";
        $this->tags['liclose']  = "</li>";
        $this->tags['liopenlast']   = "<li class=\"breadcrumb-item flex-shrink-0 flex-xl-shrink-1\" itemprop=\"itemListElement\" itemscope itemtype=\"http://schema.org/ListItem\">";
        $this->tags['licloselast']  = "</li>";
    }

    public function add($crumb, $href)
    {

        if (!$crumb or !$href) return; // if the title or Href not set return 

        $this->breadcrumbs[] = array(
            'crumb' => $crumb,
            'href' => $href,
        );
    }


    public function render()
    {

        $output  = $this->tags['navopen'];
        $output .= $this->tags['olopen'];

        $count = count($this->breadcrumbs) - 1;

        foreach ($this->breadcrumbs as $index => $breadcrumb) {

            if ($index == $count) {
                $output .= $this->tags['liopenlast'];
                $output .= '<span itemprop="item" itemprop="name" class="breadcrumb__item-link"><meta itemprop="name" content="' . $breadcrumb['crumb'] . '">';
                $output .= $breadcrumb['crumb'];
                $output .= '</span><meta itemprop="position" content="' . $index . '" />';
                $output .= $this->tags['licloselast'];
            } else if ($index == 0) {
                $output .= $this->tags['liopenfirst'];
                $output .= '<a itemprop="item" itemprop="name" class="breadcrumb__item-link" href="' . base_url() . $breadcrumb['href'] . '"><meta itemprop="name" content="Home">';
                $output .= $breadcrumb['crumb'];
                $output .= '</a><meta itemprop="position" content="' . $index . '" />';
                $output .= $this->tags['liclosefirst'];
            } else {
                $output .= $this->tags['liopen'];
                $output .= '<a itemprop="item" itemprop="name" class="breadcrumb__item-link" href="' . base_url() . $breadcrumb['href'] . '"><meta itemprop="name" content="' . $breadcrumb['crumb'] . '">';
                $output .= $breadcrumb['crumb'];
                $output .= '</a><meta itemprop="position" content="' . $index . '" />';
                $output .= $this->tags['liclose'];
            }
        }

        $output .= $this->tags['olclose'];
        $output .= $this->tags['navclose'];

        return $output;
    }

    public function buildAuto()
    {

        $urisegments = $this->URI->getSegments();

        $output  = $this->tags['navopen'];
        $output .= $this->tags['olopen'];

        $crumbs = array_filter($urisegments);

        $result = array();
        $path = '';

        // SUBTRACT 1 FROM COUNT IF THE LAST LINK IS TO NOT BE A LINK
        $count = count($crumbs);

        if ($this->clickable) {

            $count = count($crumbs) - 1;
        }


        foreach ($crumbs as $k => $crumb) {

            $path .= '/' . $crumb;

            $name = ucwords(str_replace(array(".php", "_"), array("", " "), $crumb));
            $name = ucwords(str_replace('-', ' ', $name));

            if ($k != $count) {

                $result[] = $this->tags['liopen'] . '<a class="breadcrumb__item-link" href="' . $path . '"> ' . $name . '</a>' . $this->tags['liclose'];
            } else {

                $result[] = $this->tags['liopen'] . $name . $this->tags['liclose'];
            }
        }

        $output .= implode($result);
        $output .= $this->tags['olclose'];
        $output .= $this->tags['navclose'];

        return $output;
    }
}
