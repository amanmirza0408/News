<?php 
#$cn = mysqli_connect("localhost", "root", "") or die("Error In Connecting Server"); 
#mysqli_select_db($cn, "news") or die("Error In Selecting Database"); 
?> 


<?php
$cn = mysqli_connect("localhost", "root", "password", "news", 3307) or die("Error In Connecting Server: " . mysqli_connect_error());
?>


