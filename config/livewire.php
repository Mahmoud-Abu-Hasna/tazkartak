<?php

return [
    /*
    |---------------------------------------------------------------------------
    | wire:navigate progress bar
    |---------------------------------------------------------------------------
    |
    | Livewire's built-in bar only shows for wire:navigate page changes, not for
    | in-page AJAX actions (wire:click, form submits). We disable it and drive a
    | single branded "line loader" ourselves (resources/js/app.js + #app-progress
    | in resources/css/app.css) that reacts to BOTH navigation and AJAX requests,
    | so the same orange line shows on every transition across the public site
    | and the admin panel — with no double bar. Every other Livewire setting
    | keeps its package default (the service provider shallow-merges this file).
    |
    */
    'navigate' => [
        'show_progress_bar' => false,
    ],
];
