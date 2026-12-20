<?php
require 'db.php';
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $name=trim($_POST['name']??'');
 $email=strtolower(trim($_POST['email']??''));
 $mobile=trim($_POST['mobile']??'');
 $address=trim($_POST['address']??'');
 $pw=$_POST['password']??'';
 if(!$name || mb_strlen($name)>120 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>190 || !preg_match('/^[6-9][0-9]{9}$/',$mobile) || $address==='' || mb_strlen($address)>500 || strlen($pw)<10){
  $error='Enter name, valid email, 10-digit Indian mobile number, address and password (minimum 10 characters).';
 }else{
  try{
   $stmt=$pdo->prepare("INSERT INTO users(name,email,mobile,address,password_hash,role) VALUES(?,?,?,?,?,'customer')");
   $stmt->execute([$name,$email,$mobile,$address,password_hash($pw,PASSWORD_DEFAULT)]);
   header('Location: login.php');exit;
  }catch(PDOException $e){$error='Registration failed. Email or mobile number may already be registered, or database migration is pending.';}
 }
}
?>
<!doctype html><html><head><meta name="viewport" content="width=device-width,initial-scale=1"><link rel="stylesheet" href="style.css"><title><span data-en="Register" data-hi="पंजीकरण">Register</span></title><script src="config.js"></script><script src="app.js" defer></script></head><body><main class="wrap"><div><button type="button" data-lang="en">English</button> <button type="button" data-lang="hi">हिन्दी</button></div><h1><span data-en="Customer Registration" data-hi="ग्राहक पंजीकरण">Customer Registration</span></h1><p><?=htmlspecialchars($error)?></p><form method="post"><label><span data-en="Full Name" data-hi="पूरा नाम">Full Name</span><input name="name" required maxlength="120"></label><label><span data-en="Email Address" data-hi="ईमेल पता">Email Address</span><input type="email" name="email" required maxlength="190"></label><label><span data-en="Mobile Number" data-hi="मोबाइल नंबर">Mobile Number</span><input type="tel" name="mobile" inputmode="numeric" pattern="[6-9][0-9]{9}" maxlength="10" required></label><label><span data-en="Address" data-hi="पता">Address</span><textarea name="address" maxlength="500" required></textarea></label><label><span data-en="Password" data-hi="पासवर्ड">Password</span><input type="password" name="password" minlength="10" required></label><button class="button" type="submit"><span data-en="Register" data-hi="पंजीकरण">Register</span></button></form><a href="login.php"><span data-en="Login" data-hi="लॉगिन">Login</span></a></main></body></html>