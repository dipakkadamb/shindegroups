
  function submitFrm(id) {
flag=true;
$('.btn1').hide()
$('.btn2').show()

$("#div1").css("display","none");
$("#div2").css("display","block");
var name=$("#name"+id).val();
var number=$("#number"+id).val();
var email=$("#email"+id).val();
var message=$("#message"+id).val();

 if(!name){
   flag=false;
    swal({
 
 text: "Please enter your name..",
 icon: "error",
 button: "OK",
});
flag=false;
 }

else if(IsValidateMob(number)==false){
swal({
 
 text: "Please enter your 10 digit mobile number..",
 icon: "error",
 button: "OK",
});
flag=false;
}

else if(IsvalidEmail(email)==false){
swal({
 
 text: "Please enter your valid business email id",
 icon: "error",
 button: "OK",
});
flag=false;
}

else if(!message){
   flag=false;
    swal({
 
 text: "Please enter your message..",
 icon: "error",
 button: "OK",
});
 }



if(flag){
    console.log("comng")
  
  var x=$('#submit-to-google-sheet'+id).serialize()
  console.log(x)

$.ajax({
 type:"POST",
 url:"https://script.google.com/macros/s/AKfycbwzCcNjH1UZYwfja4IQSdFcW9VJIPHm_ZJ0hD9NXUvl_YAB9sp01eC1NVGL-IwMPj1E/exec",
  
  data:$('#submit-to-google-sheet'+id).serialize(),
  success:function(data){ 
    $('.btn1').show()
$('.btn2').hide()

/*div1*/       
  console.log(data.result);             
if (data.result=="success") {
 document.getElementById("submit-to-google-sheet"+id).reset();
 swal({
 title: "Thank you!",
 text: "Your message has been sent. Thank you!",
 icon: "success",
 button: "OK",
});
// location.replace("thank-you.html")
     
} else {
   swal({
 title: "Something wrong!",
 text: "Please try again later !",
 icon: "error",
 button: "OK",
});

}
 $("#div1").css("display","block");
 $("#div2").css("display","none");
  }/*error: function (XMLHttpRequest, textStatus) {
 $("#div1").css("display","block");
 $("#div12").css("display","none");
      if (textStatus == 'Unauthorized') {
   alert('custom message. Error: ');
} else {
   alert('custom message. Error: ' );
}
  }*/
     
    
});
}else{
 $("#div1").css("display","block");
 $("#div2").css("display","none");
    $('.btn1').show()
$('.btn2').hide()

}
}
//mobile validation
function IsValidateMob(mobno){

var mobno=mobno.trim();
var flag=true;
if(!(mobno.length==10))  
flag=false;
if(isNaN(mobno))
flag=false;
if (!flag){
return false;
}
}
// Only number allowed
function isNumber(evt) {
   evt = (evt) ? evt : window.event;
   var charCode = (evt.which) ? evt.which : evt.keyCode;
   if (charCode > 31 && (charCode < 48 || charCode > 57)) {
      
       return false;
   }

   return true;
}

//email validation
function IsvalidEmail(mailid) {
console.log("call"+mailid)
var str = mailid
var flag = true;
var at = "@";
var dot = ".";
var lat = str.indexOf(at)
var lstr = str.length
var ldot = str.indexOf(dot)
var lastDotPos = str.lastIndexOf('.');
var outputString = '';



for(var i=parseInt(lastDotPos)+1; i<str.length;i++)
{ 
outputString = outputString + str[i];

}

if (str.indexOf(at) == -1)
flag = false;
if (str.indexOf(at) == -1 || str.indexOf(at) == 0
|| str.indexOf(at) == lstr)
flag = false;
if (str.indexOf(dot) == -1 || str.indexOf(dot) == 0
|| str.indexOf(dot) == lstr)
flag = false;
if (str.indexOf(at, (lat + 1)) != -1)
flag = false;
if (str.substring(lat - 1, lat) == dot
|| str.substring(lat + 1, lat + 2) == dot)
flag = false;
if (str.indexOf(dot, (lat + 2)) == -1)
flag = false;
if (str.indexOf(" ") != -1)
flag = false;



// if(!(outputString=="com"||outputString=="in"||outputString=="co"||outputString=="shiksha"||outputString=="info"||outputString=="org"||outputString=="net"||outputString=="edu"||outputString=="ac"||outputString=="gen"||outputString=="tel"||outputString=="biz"||outputString=="gmail"||outputString=="yahoo"))
// flag=false;


// if (flag){
// var s=mailid.split('@')
// s=s[1].split('.')

// outputString=s[0]
// if((outputString=="gmail"||outputString=="yahoo"))
// flag=false;
// }


if (!flag){
 console.log(flag)
  return false;
 
}
}
