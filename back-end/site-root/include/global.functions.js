

function isEmail(address){
  if(address.length==0){
    return false;
  }
  var regex = /^(([^<>()\[\]\\.,;:\s@"]+(\.[^<>()\[\]\\.,;:\s@"]+)*)|(".+"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/;
  return regex.test(address);            
}

function formatSizeUnits(bytes){
  var value=0;
  var units='bytes';
  if      (bytes >= 1073741824) { value=(bytes / 1073741824).toFixed(2); units='GB'; }
  else if (bytes >= 1048576)    { value=(bytes / 1048576).toFixed(2); units='MB'; }
  else if (bytes >= 1024)       { value=(bytes / 1024).toFixed(2); units='KB'; }
  else if (bytes > 1)           { value=bytes; units='bytes'}
  else if (bytes == 1)          { value=0; units='byte';}
  else                          { value=0; units='bytes';}
  return {
    value:value,
    units:units
  };
}

function testAcl(acl, cat, item){
  if(acl.userLevel=="ADM"){
    return true;
  }
  if(acl.permissions[cat]){
    if(acl.permissions[cat][item]){
      return true;
    }
  }
  return false;
}

function cleanString(input) {
  var output = "";
  if(typeof input=='string'){
    for (var i = 0; i < input.length; i++) {
      if (input.charCodeAt(i) <= 127) {
        output += input.charAt(i);
      } else {
        output += "&#" + input.charCodeAt(i) + ";";
      }
    }
  }else{
    output=input;
  }
  return output;
}