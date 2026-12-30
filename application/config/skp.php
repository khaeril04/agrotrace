<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Konfigurasi fitur SKP Fungsional (menu khusus Administrator).
 * Kunci API AI dapat diisi lewat environment variable atau langsung di sini.
 */
$config['skp_template'] = FCPATH . 'assets/templates/skp_fungsional_template.docx';
$config['skp_python'] = getenv('SKP_PYTHON') ?: 'D:/laragon/bin/python/python-3.13/python.exe';
$config['skp_chrome'] = getenv('SKP_CHROME') ?: 'C:/Program Files/Google/Chrome/Application/chrome.exe';
$config['skp_ai_api_key'] = getenv('SKP_AI_API_KEY') ?: '';
$config['skp_ai_base_url'] = rtrim(getenv('SKP_AI_BASE_URL') ?: 'https://api.openai.com/v1', '/');
$config['skp_ai_model'] = getenv('SKP_AI_MODEL') ?: 'gpt-4o-mini';
$config['skp_ai_timeout'] = 60;
