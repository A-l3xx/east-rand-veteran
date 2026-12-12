<?php

declare(strict_types=1);
require_once __DIR__.'/config/app.php';
require_once __DIR__.'/config/database.php';
require_once __DIR__.'/includes/csrf.php';

if($_SERVER['REQUEST_METHOD']!=='POST'){header('Location: '.BASE_URL.'/contact.php');exit;}
if(!csrf_verify((string)($_POST['csrf_token']??''))){$_SESSION['contact_notice']='Your form session expired. Please try again.';header('Location: '.BASE_URL.'/contact.php#contact-form');exit;}
$type=trim((string)($_POST['subject']??'general'));
$allowed=['membership','fixture','tournament','sponsorship','media','community','general'];if(!in_array($type,$allowed,true))$type='general';
$name=trim((string)($_POST['name']??''));$email=trim((string)($_POST['email']??''));$phone=trim((string)($_POST['phone']??''));$org=trim((string)($_POST['organisation']??''));$message=trim((string)($_POST['message']??''));
if($name===''||!filter_var($email,FILTER_VALIDATE_EMAIL)||$message===''||!isset($_POST['consent'])){$_SESSION['contact_notice']='Please complete your name, valid email, message and consent.';header('Location: '.BASE_URL.'/contact.php#contact-form');exit;}
if(strlen($message)>1500)$message=substr($message,0,1500);
try{$pdo=database();$st=$pdo->prepare("INSERT INTO contact_enquiries(enquiry_type,full_name,email,phone,organisation,message,status) VALUES(:t,:n,:e,:p,:o,:m,'new')");$st->execute(['t'=>$type,'n'=>$name,'e'=>$email,'p'=>$phone?:null,'o'=>$org?:null,'m'=>$message]);$_SESSION['contact_notice']='Thank you. Your enquiry has been sent to the club administration portal.';}catch(Throwable $e){error_log('[Contact Submit] '.$e->getMessage());$_SESSION['contact_notice']='The club enquiry database is unavailable right now. Please try again later.';}
header('Location: '.BASE_URL.'/contact.php#contact-form');exit;
