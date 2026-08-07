<?php 
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', '1');
  function AddSubscription($Core){

    //Gather the incoming POST data...
    $subData=$_POST['subscriptionData'];

    //Check to make sure they're not already in the database.
    $sql="SELECT COUNT(subId) AS subCt FROM subscriptions WHERE email=?";
    $subRes=$Core->Prepared($sql,'s',array($subData['email']));
    $subCt=$subRes->fetch_assoc();
    if($subCt['subCt']>0){
      //We have a database match on the email address, reject it.
      return array(
        'result'=>0,
        'msg'=>'Duplicate subscription detected'
      );
    }
    
    //Put the sub data into a params array for SQL prepared statement.  We have to do this to ensure 
    //the ordering of the variables is correct.
    $params=array(
      $subData['nameFirst'],
      $subData['nameLast'],
      $subData['email']
    );

    //Set the param types for the prepared statement
    $filter='sss';

    //Grab a token for the sub ID
    $token=$Core->GenerateToken('subscriptions','subId');

    $sql="INSERT INTO subscriptions (subId, nameFirst, nameLast, email) VALUES ('$token',?,?,?)";
    $Core->Prepared($sql,$filter,$params);

    return array(
      'result'=>1
    );

  }