<?php
require CORE_DOC_ROOT."assets/sendgrid/SendGrid/vendor/autoload.php";
	
/***************************************************
***************************************************

	Example data to use sendgrid emails
		-Use arrays inside $to_array for more complex sends including names and substitutions
		-Use a basic array of emails for basic sends that only need email addresses
		-Use 'subs' for content substitutions in emails, must be array
		-Use subject to override the default subject to allow for personalization beyond substitutions
		-Use $force_multiple=true to ensure separate emails to $to_array even if there are no substitutions
		-Use $force_multiple=false to allow a single email to multiple recipients if there are no substitutions
		-Any substitution data automatically forces separate emails to each recipient
	
	$to_array = array(
		[
			'email' => 'email1@gmail.com',
			'name'	=> 'Example User1',
			'subs'	=>
				[
					'-name-' => 'Example User 1',
					'-github-' => 'http://github.com/example_user1'
				],
			'subject' => 'Subject Override'
		],
		[
			'email' => 'email2@gmail.com',
			'name'	=> 'Example User2',
			'subs'	=>
				[
					'-name-' => 'Example User 2',
					'-github-' => 'http://github.com/example_user2'
				]
		],
		[
			'email' => 'email3@gmail.com',
			'name'	=> 'Example User3',
			'subs'	=>
				[
					'-name-' => 'Example User 3',
					'-github-' => 'http://github.com/example_user3'
				]
		]
	);
	$to_array = array('email1@gmail.com','email2@gmail.com','email3@gmail.com');
	$tag_array = array("Toolbox", "Toolbox Invite");
	
	sendEmail("Test Subject", "-name-, This is Plain Text", "-name-, <br><br>This is <strong>HTML</strong>", $to_array,$tag_array,true,true);
	
********************************************************
********************************************************/

function sendEmail($subject='',$txt='',$html='',$to_array=array(),$tag_array=array(),$tracking=true,$force_multiple=true,$attachment=null){
	$batch_size = 500; // Library max is 1000, lets keep it well under that.  Maybe 500 for production
	if(count($to_array) < $batch_size){
		dosendEmail($subject,$txt,$html,$to_array,$tag_array,$tracking,$force_multiple,$attachment);
	} else { 
		$batch_array = array();
		foreach($to_array as $to_email){
			array_push($batch_array, $to_email);
			if(count($batch_array)>=$batch_size){
				dosendEmail($subject,$txt,$html,$batch_array,$tag_array,$tracking,$force_multiple,$attachment);
				$batch_array = array();
			}
		}
		if(count($batch_array)>0){
			dosendEmail($subject,$txt,$html,$batch_array,$tag_array,$tracking,$force_multiple,$attachment);
		}
	}
}

function dosendEmail($subject='',$txt='',$html='',$to_array=array(),$tag_array=array(),$tracking=true,$force_multiple=true,$attachment=null){
	$Core=new Core;
	$SG_API_KEY = $Core->GetSetting('sendGridKey');
	$from = new \SendGrid\Mail\From("toolbox@royalcaribbeanpresscenter.com", "Royal Caribbean Press Center Toolbox");
	
	if(count($to_array)>0){
	
		$tos = array();
		foreach($to_array as $to){
			if(is_array($to)){ // If this is an array use the data, otherwise use the email string provided
				if(isset($to['email'])){
					if(!isset($to['name'])){
						$to['name'] = $to['email'];
					}
					if(!isset($to['subs'])){
						if($force_multiple){
							$to['subs'] = array('-email-' => $to);
						} else {
							$to['subs'] = array();
						}
					}
					$temp_to = new \SendGrid\Mail\To(
				        $to['email'],
				        $to['name'],
				        $to['subs'],
				        $to['subject']
				    );
				    array_push($tos, $temp_to);
				}
			} else {
				if($force_multiple){
					$sub = array('-email-' => $to);
				} else {
					$sub = array();
				}
				$temp_to = new \SendGrid\Mail\To(
			        $to,
			        null,
			        $sub
			    );
			    array_push($tos, $temp_to);
			}
		}
				
		$subject = new \SendGrid\Mail\Subject($subject); // default subject
		if($txt!=''){
			$plainTextContent = new \SendGrid\Mail\PlainTextContent($txt);
		}
		if($html!=''){
			$htmlContent = new \SendGrid\Mail\HtmlContent($html);
		}
		$globalSubstitutions = array();
				
		$email = new \SendGrid\Mail\Mail(
		    $from,
		    $tos,
		    $subject, // or array of subjects, these take precendence
		    $plainTextContent,
		    $htmlContent,
		    $globalSubstitutions
		);
		
		if($tracking){
			$email->setClickTracking(true);
			$email->setOpenTracking(true);
		}
		
		if($attachment!=''){
			$filename = basename($attachment);
			$file_encoded = base64_encode(file_get_contents($attachment));
			$mime = mime_content_type($attachment);
			$email->addAttachment(
			    $file_encoded,
			    $mime,
			    $filename,
			    "attachment"
			);
		}
		
		if(is_array($tag_array) && count($tag_array) > 0){
			$email->addCategories($tag_array);
		}
		
		$sendgrid = new \SendGrid($SG_API_KEY);
		try {
		    $response = $sendgrid->send($email);
		    return true;
		} catch (Exception $e) {
		    error_log('Caught exception: '.  $e->getMessage());
		}
	}
	return false;
}
	
?>
