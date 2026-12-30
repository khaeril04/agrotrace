<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/*
| -------------------------------------------------------------------------
| Hooks
| -------------------------------------------------------------------------
| This file lets you define "hooks" to extend CI without hacking the core
| files.  Please see the user guide for info:
|
|	https://codeigniter.com/userguide3/general/hooks.html
|
*/

/* Integrasi SIPAGU: baca sesi SIPAGU sebelum session CodeIgniter dimulai. */
$hook['pre_system'][] = array(
	'class'    => '',
	'function' => 'agro_sso_boot',
	'filename' => 'Sso_auth.php',
	'filepath' => 'hooks',
);
