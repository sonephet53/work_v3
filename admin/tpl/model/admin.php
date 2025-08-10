<?php
if(!defined('MAC_ADMIN')){
	exit('Access Denied');
}

if($method=='check')
{
	$m_name = be('post','m_name'); ckSql($m_name);
	$m_password = be('post','m_password'); ckSql($m_password); $m_password = md5($m_password);
	$m_check = be('post','m_check'); ckSql($m_check);
	if (empty($m_name) || empty($m_password) || empty($m_check)){
		alertUrl ('请输入您的用户名、密码和安全码!!!','?m=admin-login');
	}
	$row = $db->getRow('SELECT * FROM {pre}manager WHERE m_name=\''. $m_name .'\' AND m_password = \''. $m_password .'\' AND m_status=1');
	if ( ($row) && ($m_check==$MAC['app']['safecode']) ){
		$_SESSION['adminauth'] = TRUE;
		$_SESSION['adminid'] = $row['m_id'];
		$_SESSION['adminname'] = $row['m_name'];
		session_regenerate_id();
		$randnum = md5(rand(1,99999999));
		//sCookie ('adminid',$row['m_id']);
		//sCookie ('adminname',$row['m_name']);
		sCookie ('adminlevels',$row['m_levels']);
		//sCookie ('admincheck',md5($randnum . '-'.$row['m_name'] .'-'.$row['m_id'].'-'.getIP()));
		$db->Update('{pre}manager',array('m_logintime','m_loginip','m_random'),array(time(),ip2long(getIP()),$randnum),' m_id='. $row['m_id']);
		redirect('?m=admin-index');
	}
	else{
		alertUrl ('您输入的用户名和密码不正确或者您不是系统管理员!','?m=admin-login');
	}
}

elseif($method=='login')
{
	$plt->set_file('main', $ac.'_'.$method.'.html');
	$plt->parse('mains', 'main');
}

elseif($method=='logout')
{
	if(isset($_SESSION['adminauth'])){
		unset($_SESSION);
		session_destroy();
    }
	sCookie ('adminname','');
	sCookie ('adminid','');
	sCookie ('adminlevels','');
	sCookie ('admincheck', '');
	redirect('?m=admin-login');
}

elseif($method=='index'){
	$plt->set_file('main', $ac.'_'.$method.'.html');
	$plt->set_block('main', 'list_quickmenu', 'rows_quickmenu');
	
	$plt->set_var('levels', getCookie('adminlevels') );
	
	$path = 'tpl/config/quickmenu.txt';
	if(file_exists($path)){
		$fc = file_get_contents($path);
		$fc = ' ↓↓↓自定义菜单区域↓↓↓,javascript:void(0);return false;'.chr(10) . $fc;
		$fc = str_replace(chr(13),'',$fc);

		$arr = explode(chr(10),$fc);

		$i=1;
		foreach($arr as $a){
			if(!empty($a)){
				$one = explode(',',$a);
				$plt->set_var('quickid', 'quick'.$i);
				$plt->set_var('quickname', $one[0]);
				$plt->set_var('quickurl', $one[1]);
				unset($one);
				$i++;
			}
			$plt->parse('rows_quickmenu','list_quickmenu',true);
		}
		if($i==1){
			$plt->set_var('rows_quickmenu','');
		}
	}
	else{
		$plt->set_var('list_quickmenu','');
	}
	
}

elseif($method=='wel'){
    $plt->set_file('main', $ac.'_'.$method.'.html');

	$ok='<font color=green><strong>√ </strong></font>';
	$err='<font color=red><strong>× </strong></font>';	
	$gd = @gd_info();
	$colarr = array('OS','SOFTWARE','DIR','SERVERNAME','VERSION','MYSQL','ALLOW_URL_FOPEN','FILE_GET_CONTENTS','CURL','DOMXML','UPLOAD_MAX_FILESIZE','GDVERSION');
	$valarr = array(
		PHP_OS,
		$_SERVER['SERVER_SOFTWARE'],
		$MAC['site']['installdir'],
		$_SERVER['SERVER_NAME'].'('.$_SERVER['SERVER_ADDR'].':'.$_SERVER['SERVER_PORT'].')',
		PHP_VERSION,
		$GLOBALS['MAC']['db']['type']=='mysqli' ? mysqli_get_client_info() : mysql_get_client_info(),
		ini_get('allow_url_fopen') ? $ok : $err,
		function_exists(@file_get_contents) ? $ok : $err,
		function_exists(@curl_init) ? $ok : $err,
		function_exists(@dom_import_simplexml) ? $ok : $err,
		get_cfg_var('file_uploads') ? $ok.get_cfg_var('upload_max_filesize') : $err,
		$gd['GD Version'] ? $ok.$gd['GD Version'] : $err
	);
	for($i=0;$i<count($colarr);$i++){
		$plt->set_var('PHP_'.$colarr[$i],$valarr[$i]);
	}

	$sql_update = false;
    $sql_file='bak/database.php';
	if(file_exists($sql_file)){
        $sql_update = true;
    }


    $plt->set_if('main','sql_update',$sql_update);

}

elseif($method=='quickmenusave')
{
	$quickmenu = be('post','quickmenu');
	fwrite(fopen('tpl/config/quickmenu.txt','wb'),$quickmenu);
	redirect('?m=admin-index','top.');
}

elseif($method=='quickmenu')
{
	$plt->set_file('main', $ac.'_'.$method.'.html');
	$path = 'tpl/config/quickmenu.txt';
	if(!file_exists($path)){
		showErr('System','缺少文件'.$path);
	}
	$fc = file_get_contents($path);
	$plt->set_var("quickmenu",$fc);
}

elseif($method=='updatecache')
{
	$colarr=array('app','art','artlist','artsearch','arttopicindex','arttopiclist','client','vod','voddown','vodlist','vodplay','vodsearch','vodtopicindex','vodtopiclist');
	$path='../cache/';
	
	switch($p['flag'])
	{
		case 'index':
			$f= '../index.'.$MAC['app']['suffix'];
			if(file_exists($f)){ unlink($f); }
			break;
		case 'data':
			$f=MAC_ROOT.'/cache/cache_data.lock';
			if(file_exists($f)){ unlink($f); }
			updateCacheFile();
			break;
		case 'mem':
			foreach($colarr as $a){
				delFileUnderDir($path.$a,'inc');
			}
			break;
		case 'file':
			foreach($colarr as $a){
				delFileUnderDir($path.$a,'html');
			}
			break;
		default:
			break;
	}
}

elseif($method=='update')
{
	echo '已经关闭在线升级服务';
}

elseif($method=='update2sql')
{
	echo '已经关闭在线升级服务';
}

elseif($method=='update3cache')
{
	echo '已经关闭在线升级服务';
}

elseif($method=='updateone')
{
	echo '已经关闭在线升级服务';
}

else
{
	showErr('System','未找到指定系统模块');
}
?>