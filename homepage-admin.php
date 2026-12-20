<?php
require 'db.php';
if(empty($_SESSION['uid'])||($_SESSION['role']??'')!=='admin'){http_response_code(403);exit('Admin access required.');}
if(empty($_SESSION['cms_token']))$_SESSION['cms_token']=bin2hex(random_bytes(32));
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');}
function validUrl($v){return $v===''||preg_match('~^https?://[^\\s<>"\\x00-\\x1f]+$~i',$v)||preg_match('~^(?!/)(?!.*\\.\\.)[a-z0-9_/-]+(?:\\.(?:php|jpg|jpeg|png|webp|gif))?(?:#[a-z0-9_-]+)?$~i',$v);}
function uploadImage($key){
 if(!isset($_FILES[$key])||$_FILES[$key]['error']===UPLOAD_ERR_NO_FILE)return null;
 $file=$_FILES[$key];
 if($file['error']!==UPLOAD_ERR_OK)throw new RuntimeException('Image upload failed.');
 if($file['size']<=0||$file['size']>3*1024*1024)throw new RuntimeException('Image must be 3 MB or smaller.');
 if(!is_uploaded_file($file['tmp_name']))throw new RuntimeException('Invalid uploaded file.');
 $info=@getimagesize($file['tmp_name']);
 if(!$info||$info[0]<1||$info[1]<1||$info[0]>6000||$info[1]>6000)throw new RuntimeException('Invalid image dimensions.');
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
 $extensions=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
 if(!isset($extensions[$mime])||!in_array($info['mime'],array_keys($extensions),true)||$info['mime']!==$mime)throw new RuntimeException('Only JPG, PNG and WebP images are accepted.');
 $dir=__DIR__.DIRECTORY_SEPARATOR.'uploads';
 if(!is_dir($dir)&&!mkdir($dir,0755,true))throw new RuntimeException('Cannot create uploads directory.');
 $filename=bin2hex(random_bytes(16)).'.'.$extensions[$mime];
 if(!move_uploaded_file($file['tmp_name'],$dir.DIRECTORY_SEPARATOR.$filename))throw new RuntimeException('Unable to save image.');
 return 'uploads/'.$filename;
}
$types=[
 'slide'=>['table'=>'homepage_slides','fields'=>['title_en'=>180,'title_hi'=>180,'subtitle_en'=>500,'subtitle_hi'=>500,'image_url'=>500,'button_text'=>80,'button_url'=>500],'image'=>'image_url'],
 'client'=>['table'=>'homepage_clients','fields'=>['client_name'=>180,'logo_url'=>500,'website_url'=>500],'image'=>'logo_url'],
 'notice'=>['table'=>'homepage_notices','fields'=>['title_en'=>180,'title_hi'=>180,'details_en'=>500,'details_hi'=>500,'image_url'=>500,'link_url'=>500],'image'=>'image_url'],
 'testimonial'=>['table'=>'homepage_testimonials','fields'=>['customer_name'=>150,'customer_role'=>150,'quote_en'=>2000,'quote_hi'=>2000,'photo_url'=>500],'image'=>'photo_url']
];
$error='';$notice='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 try{
  if(!hash_equals($_SESSION['cms_token'],$_POST['token']??''))throw new RuntimeException('Invalid request token.');
  $type=$_POST['type']??'';
  if(!isset($types[$type]))throw new RuntimeException('Invalid item type.');
  $config=$types[$type];$table=$config['table'];$id=max(0,(int)($_POST['id']??0));
  if(($_POST['action']??'')==='delete'){
   if($id<1)throw new RuntimeException('Invalid item ID.');
   $stmt=$pdo->prepare("DELETE FROM $table WHERE id=?");$stmt->execute([$id]);$notice='Item deleted / आइटम हटाया गया।';
  }else{
   $values=[];
   foreach($config['fields'] as $field=>$max){$value=trim((string)($_POST[$field]??''));if(mb_strlen($value)>$max)throw new RuntimeException('Field too long: '.$field);$values[$field]=$value;}
   $first=array_key_first($config['fields']);if($values[$first]==='')throw new RuntimeException('Name/title required.');
   if($type==='testimonial'&&$values['quote_en']===''&&$values['quote_hi']==='')throw new RuntimeException('Testimonial text required.');
   foreach($values as $field=>$value){if(str_ends_with($field,'_url')&&!validUrl($value))throw new RuntimeException('Invalid image or website URL.');}
   $uploaded=uploadImage('image_file');if($uploaded!==null)$values[$config['image']]=$uploaded;
   $values['sort_order']=max(-9999,min(9999,(int)($_POST['sort_order']??0)));
   $values['is_active']=isset($_POST['is_active'])?1:0;
   if($type==='testimonial')$values['rating']=max(1,min(5,(int)($_POST['rating']??5)));
   $columns=array_keys($values);$params=array_values($values);
   if($id){$assign=implode(',',array_map(fn($c)=>"$c=?",$columns));$stmt=$pdo->prepare("UPDATE $table SET $assign WHERE id=?");$stmt->execute([...$params,$id]);}
   else{$names=implode(',',$columns);$marks=implode(',',array_fill(0,count($columns),'?'));$stmt=$pdo->prepare("INSERT INTO $table ($names) VALUES ($marks)");$stmt->execute($params);}
   $notice='Saved successfully / सफलतापूर्वक सेव किया गया।';
  }
 }catch(Throwable $ex){$error=$ex instanceof PDOException?'Database operation failed.':$ex->getMessage();}
}
$items=[];foreach($types as $type=>$config){$items[$type]=$pdo->query('SELECT * FROM '.$config['table'].' ORDER BY sort_order,id')->fetchAll();}
$labels=[
 'title_en'=>['Title English','अंग्रेज़ी शीर्षक'],'title_hi'=>['Title Hindi','हिंदी शीर्षक'],
 'subtitle_en'=>['Description English','अंग्रेज़ी विवरण'],'subtitle_hi'=>['Description Hindi','हिंदी विवरण'],
 'image_url'=>['Banner Image URL','बैनर इमेज लिंक'],'button_text'=>['Button Text','बटन टेक्स्ट'],'button_url'=>['Button Link','बटन लिंक'],
 'details_en'=>['Notice Details English','नोटिस विवरण अंग्रेज़ी'],'details_hi'=>['Notice Details Hindi','नोटिस विवरण हिंदी'],'link_url'=>['Offer Link','ऑफर लिंक'],
 'client_name'=>['Client Name','क्लाइंट का नाम'],'logo_url'=>['Client Logo URL','क्लाइंट लोगो लिंक'],'website_url'=>['Client Website','क्लाइंट वेबसाइट'],
 'customer_name'=>['Customer Name','ग्राहक का नाम'],'customer_role'=>['Company / Designation','कंपनी / पद'],
 'quote_en'=>['Review English','अंग्रेज़ी समीक्षा'],'quote_hi'=>['Review Hindi','हिंदी समीक्षा'],'photo_url'=>['Customer Photo URL','ग्राहक फोटो लिंक']
];
function field($key,$value,$limit,$labels){
 $en=$labels[$key][0];$hi=$labels[$key][1];$out='<label><span data-en="'.h($en).'" data-hi="'.h($hi).'">'.h($en).'</span>';
 if(in_array($key,['subtitle_en','subtitle_hi','details_en','details_hi','quote_en','quote_hi'],true))$out.='<textarea name="'.h($key).'" maxlength="'.$limit.'">'.h($value).'</textarea>';
 else $out.='<input name="'.h($key).'" maxlength="'.$limit.'" value="'.h($value).'">';
 return $out.'</label>';
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Content Manager | Technology Parchar</title><link rel="stylesheet" href="style.css"><style>.cmsform{background:white;border:1px solid #dbe3f0;border-radius:12px;padding:20px;margin:20px 0}.cmsform label{display:block;font-weight:600}.cmsform input[type=checkbox]{width:auto}.cmsform textarea{min-height:85px}.cmsform img{max-width:200px;max-height:120px;object-fit:contain}.cmsform .actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:15px}.cmsform .danger{background:#fce0df;border:0;padding:10px 15px;border-radius:8px}.cmsform .row{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:15px}.tabs a{display:inline-block;margin:8px;padding:10px;background:#e4efff;border-radius:8px}.cmsform input[type=file]{background:#f7faff}</style><script src="config.js"></script><script src="app.js" defer></script></head><body><header><div class="brand">Technology <span>Parchar</span></div><nav><a href="dashboard.php" data-en="Dashboard" data-hi="डैशबोर्ड">Dashboard</a><a href="index.php" data-en="Website" data-hi="वेबसाइट">Website</a><button type="button" class="lang" data-lang="en">English</button><button type="button" class="lang" data-lang="hi">हिन्दी</button></nav></header><main class="wrap"><h1 data-en="Homepage Content Manager" data-hi="होमपेज सामग्री प्रबंधन">Homepage Content Manager</h1><p class="notice"><?=h($error?:$notice)?></p><nav class="tabs"><a href="#slide" data-en="Sliders" data-hi="स्लाइडर">Sliders</a><a href="#client" data-en="Clients" data-hi="क्लाइंट">Clients</a><a href="#notice" data-en="Discount Notices" data-hi="डिस्काउंट नोटिस">Discount Notices</a><a href="#testimonial" data-en="Testimonials" data-hi="ग्राहक समीक्षाएं">Testimonials</a></nav><p data-en="Add, edit, delete and reorder items. Upload JPG, PNG or WebP images up to 3 MB. Changes appear on the homepage after refresh." data-hi="आइटम जोड़ें, बदलें, हटाएं और क्रम तय करें। 3 MB तक JPG, PNG या WebP इमेज अपलोड करें। बदलाव होमपेज रिफ्रेश करने पर दिखेंगे।">Add, edit, delete and reorder items. Upload JPG, PNG or WebP images up to 3 MB. Changes appear on the homepage after refresh.</p>
<?php foreach($types as $type=>$config):?>
<section id="<?=h($type)?>"><h2><?=h(['slide'=>'Sliders / स्लाइडर','client'=>'Clients / क्लाइंट','notice'=>'Discount Notices / डिस्काउंट नोटिस','testimonial'=>'Testimonials / ग्राहक समीक्षाएं'][$type])?></h2>
<?php foreach(array_merge([['id'=>0,'sort_order'=>0,'is_active'=>1,'rating'=>5]],$items[$type]) as $row):?>
<form class="cmsform" method="post" enctype="multipart/form-data"><input type="hidden" name="token" value="<?=h($_SESSION['cms_token'])?>"><input type="hidden" name="type" value="<?=h($type)?>"><input type="hidden" name="id" value="<?=h($row['id'])?>"><h3><?= $row['id']?'Edit #'.h($row['id']):'Add New / नया जोड़ें' ?></h3><div class="row">
<?php foreach($config['fields'] as $key=>$limit)echo field($key,$row[$key]??'',$limit,$labels);?>
</div><label><span data-en="Upload Image (optional)" data-hi="इमेज अपलोड करें (वैकल्पिक)">Upload Image (optional)</span><input type="file" name="image_file" accept="image/jpeg,image/png,image/webp"></label>
<?php if(!empty($row[$config['image']])):?><p><img src="<?=h($row[$config['image']])?>" alt="Current image"></p><?php endif;?>
<?php if($type==='testimonial'):?><label><span data-en="Rating (1 to 5)" data-hi="रेटिंग (1 से 5)">Rating (1 to 5)</span><select name="rating"><?php for($i=1;$i<=5;$i++):?><option value="<?=$i?>" <?=($row['rating']??5)==$i?'selected':''?>><?=$i?></option><?php endfor;?></select></label><?php endif;?>
<label><span data-en="Display Order" data-hi="दिखाने का क्रम">Display Order</span><input type="number" name="sort_order" value="<?=h($row['sort_order'])?>"></label><label><input type="checkbox" name="is_active" <?=!empty($row['is_active'])?'checked':''?>> <span data-en="Active / Show on Website" data-hi="सक्रिय / वेबसाइट पर दिखाएं">Active / Show on Website</span></label><div class="actions"><button class="button" type="submit" name="action" value="save" data-en="Save Changes" data-hi="बदलाव सेव करें">Save Changes</button><?php if($row['id']):?><button class="danger" type="submit" name="action" value="delete" formnovalidate onclick="return confirm('Delete this item?')" data-en="Delete" data-hi="हटाएं">Delete</button><?php endif;?></div></form>
<?php endforeach;?></section><?php endforeach;?></main></body></html>