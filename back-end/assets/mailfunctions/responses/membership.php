<?php

  function MailContent_MemberApproved(){
    $text=<<<STRING

Congratulations! This email is to inform you that your request for access at the All Inclusive Photo Project has been approved!  You may now visit the website at https://allinclusivephotoproject.com and log in using this email address and the password you selected when you first made your request.

If you do not remember your password, please use the "Forgot Password" link on the login screen to create a new password.

Thank you very much for your interest in our project!

--------
This is an automated mail.  Please do not reply to it.
STRING;
    $html=<<<HTML

        Congratulations! This email is to inform you that your request for access at the All Inclusive Photo Project has been approved!  
        You may now visit the website at <a href='https://allinclusivephotoproject.com'>https://allinclusivephotoproject.com</a> and log in using this email address and the password you selected when you first made your request.
        <br><br>
        If you do not remember your password, please use the "Forgot Password" link on the login screen to create a new password.
        <br><br>
        Thank you very much for your interest in our project!
        <br><br>
        --------<br>
        This is an automated mail.  Please do not reply to it.
HTML;
    return array(
      'text'=>$text,
      'html'=>$html
    );
  }