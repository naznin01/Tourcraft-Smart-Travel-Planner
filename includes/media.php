<?php
// Picture helpers. A missing picture simply returns '' (the page shows a gradient instead).
function find_img(string $folder, string $base): string {
    foreach (['jpg', 'jpeg', 'png', 'webp'] as $x) {
        $f = "assets/img/$folder/$base.$x";
        if (is_file(dirname(__DIR__) . '/' . $f)) return $f;
    }
    return '';
}
function dest_photo($name) { return find_img('destinations', slug($name)); }
function pkg_photo($id)    { return find_img('packages', 'package-' . (int)$id); }
function bg_css($path)     { return $path ? "background-image:url('" . e($path) . "')" : ''; }
function hero_video(string $name): string {
    foreach ([$name, 'hero'] as $n) {
        $f = "assets/video/$n.mp4";
        if (is_file(dirname(__DIR__) . '/' . $f)) return $f;
    }
    return '';
}
