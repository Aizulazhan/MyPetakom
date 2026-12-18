<!-- login.php -->
<!-- Created By: Mr. Jake Rodriguez Pomperada, MAED-IT -->
<!-- January 9, 2014 Thurday -->
<!-- Email Address : jakerpomperada@yahoo.com / jakerpomperada@gmail.com -->
<!-- Tools : PHP/MySQL -->
<html>
<head>
<title>Login Security 1.0</title>
<script type="text/javascript">
function setFocus()
{
     document.getElementById("user").focus();
}

function focusReset(){
		   document.login.user.value="";
		     document.login.pass.value="";
			document.login.user.focus();
		}

function Blank_Validator()
{
if (document.login.user.value == "" ) 
{
     alert("Please fill the user name.");
    document.login.user.focus();
  return (false);
}
else  if (document.login.pass.value == ""  ){
 alert("Please fill the password.");
   document.login.user.focus();
     return (false);
}
return (true);
}

function Redirect()
{
 location.href='registerform.php' 
 } 
</script>
</head>
<style>

input[type='text'] { font-size: 20px; color: blue; }
input[type='password'] { font-size: 20px; color: blue;}

.uni, .uni td,.uni th, .uni tr
{
font-family:comic sans ms;
font-size:15pt;
color: blue;
}
</style>
<?php
include 'connect.php';

 if (isset($_REQUEST['ok']))
 {
 // Grab User submitted information
$user = $_REQUEST["user"];
$pass = $_REQUEST["pass"];

$result=mysql_query("select * from members where username='$user' 
          AND password='$pass'")or die (mysql_error());
		
$count=mysql_num_rows($result);
$row=mysql_fetch_array($result);


if ($count > 0) 
  {
   session_start();
  $_SESSION['member_id']=$row['member_id'];
  $message =  "<script language=javascript>  location.href='welcome.php' </script>";
   }
else
{
$message=  "<script language=javascript> 
            alert(\"Sorry Invalid Password And User Name Please Try Again.\");</script>"; 
	}
	mysql_close($con);
}
?>

<br><br>
<font size=12 face="comic sans ms" color="blue"> <center>
Login and Registration System </font> </center>
<br>
<body bgcolor="#999999;" onload="setFocus()">
    <center>
    <form name="login"  method="post" action=""
	onsubmit="return Blank_Validator()" >
        <table  border class="uni">
            <tr>
                <td><label for="users">Username</label></td>
                <td><input type="text" name="user" id="user"></td>
            </tr>
            <tr>
                <td><label for="pass">Password</label></td>
                <td><input type="password" name="pass"    id="pass"></input></td>
            </tr>
            <tr>
                <td><input type="submit" name="ok" value="   OK    " 
				title="Click here to login in the system"/>
                <td>
				 <input type="button"  value=" CLEAR " onClick='focusReset()'
				title="Click here to clear the text box"/> 
            </tr>
			
        </table>
	 </form>
	 <font face="comic sans ms">
	 <center>
	  <input type="button"  value=" REGISTRATION " onClick='Redirect()'
		  title='Click here to Register New Use Account.'>
		  </center> </font>
    </center>
    <?php echo $message ?>
</body>
</html>