<?php
if(session_status()===PHP_SESSION_NONE) session_start();
require_once __DIR__.'/db.php';
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function logged_in(){return !empty($_SESSION['user']);}
function require_login(){if(!logged_in()){header('Location: /ScholarSync/login.php');exit;}}
function is_teacher(){return logged_in() && $_SESSION['user']['role']==='teacher';}
function csrf(){if(empty($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));return $_SESSION['csrf'];}
function verify_csrf(){if(!hash_equals($_SESSION['csrf']??'',$_POST['csrf']??'')){http_response_code(403);die('Invalid request token. Please go back and try again.');}}
function flash($msg,$type='success'){$_SESSION['flash']=['msg'=>$msg,'type'=>$type];}
function go($url){header('Location: '.$url);exit;}
