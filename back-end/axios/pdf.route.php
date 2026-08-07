 <?php
 error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', '1');
  use \setasign\Fpdi\Fpdi;
  require(CORE_DOC_ROOT.'assets/fpdf2/fpdf.php');
  require(CORE_DOC_ROOT.'assets/fpdf2/autoload.php');

  // error_reporting(E_ALL);
  ini_set("allow_url_fopen", true);  

  function PrintAgendas($Core){
    $listId=0;
    $userId=0;

    $listId=$_POST['listId'];
    if(isset($_POST['userId'])){
      $listId=$_POST['listId'];
    }

    if(isset($_POST['userId'])){
      $userId=$_POST['userId'];
    }
    $primaryName="";
    $primaryEmail="";

    $list=$Core->query("SELECT listName, notifications FROM lists WHERE listId=$listId")->fetch_object();
    $notifications=json_decode($list->notifications);

    foreach($notifications as $item){
      if($item->primary){
        $primaryName=$item->name;
        $primaryEmail=$item->email;
        break;
      }
    }
  
    $userCond="";
    if($userId>0){
      $userCond=" AND userId=$userId";
      
    }
    $sql="SELECT * FROM listusers WHERE listId=$listId$userCond";
    
    $listRes=$Core->query($sql);
    
    $retFile="";
    if($userId==0){
      $title=strtolower($list->listName);      
      $title=preg_replace("/[ ._]/",'-',$title);
      $title=preg_replace("/[^a-z\-]/",'',$title);
      $title=preg_replace("/--+/",'-',$title);
      $title.='.'.strtolower(date('D-m-d-Y-g-i-s-a',time()));
      $retFile="agenda-list-export-$title.pdf";
    }
   
    $pdf=new PDF('P','mm','Letter');    
    
    $pdf->AliasNbPages();
    $pdf->setSourceFile(CORE_DOC_ROOT.'assets/pdf_templates/agenda.pdf');
    $tplIdx = $pdf->importPage(1);
    

    $Core->LoadAdminData();

    
    while($lu=$listRes->fetch_object()){
      $user=$Core->query("SELECT * FROM users WHERE userId={$lu->userId}")->fetch_object();
      
      if($userId>0){
        $title=strtolower($user->lastName.' '.$user->firstName);     
        $title=preg_replace("/[ ._]/",'-',$title);
        $title=preg_replace("/[^a-z\-]/",'',$title);
        $title=preg_replace("/--+/",'-',$title);
        $title.='.'.strtolower(date('D-m-d-Y-g-i-s-a',time()));
        $retFile="agenda-export-$title.pdf";
      }
      $lu->user=$user;
      $pdf->lu=$lu;
      $pdf->Core=$Core;
      $pdf->primaryName=$primaryName;
      $pdf->primaryEmail=$primaryEmail;
      $pdf->shipId=$lu->shipId;
      $lu->sailingId=json_decode($lu->sailingId);

      $agenda=$Core->GetUserAgenda($lu->userId, $lu->sailingId, $lu->shipId, true);
      
  
      foreach($agenda as $dateGroup=>$item){

        $lines="";
        
        foreach($item as $id=>$line){
          $lineType="";
          switch($line->agendaType){
            case 2:
              $lineType="Dining";
              break;
            case 3:
              $lineType='Media/Content Creation Time';
              break;
            case 4:
              $lineType='Photography Session';
              break;
            case 5:
              $lineType='Interview';
              break;
            case 6:
              $lineType='Immersion Session';
              break;
          }
          if($lineType!=""){
            $lineType="<br> $lineType";
          }
          $line->agendaTitle=utf8_decode($line->agendaTitle);
          //{$line->timeStartF} to {$line->timeEndF}
          if($line->timeStartF==$line->timeEndF){
            $timeF="{$line->timeStartF}";
          }else{
            $timeF="{$line->timeStartF} to {$line->timeEndF}";
            
          }
          $lines.=<<<TEXT
<b>$timeF - {$line->agendaTitle}</b>$lineType<br>
TEXT;
          if($line->locationId>0){
            $line->locationName=utf8_decode($line->locationName);
            $lines.=" Location: <i>{$line->locationName}</i><br>";
          }
          if(isset($line->lineDetails) && $line->lineDetails!=""){
            $lines.=" Details: ".utf8_decode($line->lineDetails)."<br>";
          }
          if(isset($line->agendaDetails) && $line->agendaDetails!="" && $line->agendaType!=6){
            $lines.=$line->agendaDetails."<br>";
          }
          // if($id<sizeof($item)-1){
            $lines.="<hr>";
          // }
        }

        if($lines!=""){

          $lines=substr($lines,0,-4);
          
          $pdf->agendaDate=$dateGroup;
          
          $pdf->AddPage();    
          $pdf->SetAutoPageBreak(true, 20);
          
          if($Core->userId==1){ 
            // if(file_exists(CORE_DOC_ROOT.'assets/pdf_templates/agenda.pdf')){
            //   echo "Exists!";
            // }else{
            //   echo "FAIL";
            // }            
            // die();
          }
          $pdf->setSourceFile(CORE_DOC_ROOT.'assets/pdf_templates/agenda.pdf');
          $tplIdx = $pdf->importPage(1);
            
          $pdf->useTemplate($tplIdx, ['adjustPageSize' => true]);  
          // $pdf->SetMargins(10,10,10);  
          $pdf->SetXY(10,27);
          $lines=$pdf->WriteHTML($lines);
          $pdf->setFont('Arial','',8);
          $pdf->MultiCell(200,0,$lines,'L');  
        }
      }
      
    }

    $outFile=CORE_DOC_ROOT."temp/$retFile";
    $pdf->Output('F',$outFile); 
    return array(
      'result'=>1,
      'file'=>$retFile
    );
    
  }

  class PDF extends Fpdi{
    var $B=0;
    var $I=0;
    var $U=0;
    var $HREF='';
    var $ALIGN='';	
    var $lu;
    var $Core;
    var $agendaDate;
    var $primaryName;
    var $primaryEmail;
    var $agendaNotes;
    var $shipId;

    function __construct($orientation='P', $unit='mm', $format='Letter'){
        parent::__construct($orientation,$unit,$format);
        $this->B=0;
        $this->I=0;
        $this->U=0;  
    }

    public function Header(){
      $Core=$this->Core;
      $lu=$this->lu;
      $dateGroup=$this->agendaDate;
      $this->SetFont('Arial','B',14);
      $this->CenterText('Agenda for '.$lu->user->firstName.' '.$lu->user->lastName, 15);
      $this->SetFont('Arial','I',12);
      $this->CenterText($dateGroup,20);
      $this->DrawLine(23);
    }

    public function Footer(){
      $lu=$this->lu;
      $this->DrawLine(245);
      $this->SetXY(9, 246.5);    
      $txt="";
      if(isset($this->Core->adminData->ship->agendaNotesPdf)){
        $txt=$this->Core->adminData->ship->agendaNotesPdf;        
      }else{
        
        // $shipId=intval($_POST['shipId']);
        $shipId=$this->shipId;
        $txt=$this->Core->query("SELECT agendaNotesPdf FROM ships WHERE shipId=$shipId")->fetch_object()->agendaNotesPdf;
        $txt=html_entity_decode(htmlspecialchars_decode($txt));
      }
      
      $this->SetFont('Arial','',8);
      $this->MultiCell(0,3,$txt,0,'C');
      $this->SetFont('Arial', 'I', 8);
      $this->Text(10,265,"Page ".$this->PageNo().' of {nb}');   
      $this->RightJustify("Your PR Contact:", 262);
      $this->SetFont('Arial','B',8);
      $this->RightJustify($this->primaryName, 265);
      $this->SetFont('Arial','',8);
      $this->RightJustify($this->primaryEmail, 268);
    }

    public function DrawLine($y){
      $this->SetLineWidth(0.4);
      $x1=10;
      $x2=$this->GetPageWidth()-10;
      $this->Line($x1, $y, $x2, $y);
    }   

    public function RightJustify($text, $y){
      $textWidth=$this->GetStringWidth($text);
      $pageWidth=$this->GetPageWidth();
      $xPos=($pageWidth-$textWidth)-10;
      $this->Text($xPos, $y, $text);		
    }    

    public function CenterText($text, $y){
      $textWidth=$this->GetStringWidth($text);
      $pageWidth=$this->GetPageWidth();
      $pageHalf=floor($pageWidth/2);
      $textHalf=floor($textWidth/2);
      $x=$pageHalf-$textHalf;
      $this->Text($x, $y, $text);
    }

    public function WriteHTML($html){
      //HTML parser
      $html=str_replace("\n",' ',$html);
      $a=preg_split('/<(.*)>/U',$html,-1,PREG_SPLIT_DELIM_CAPTURE);
      foreach($a as $i=>$e){
        if($i%2==0){
          //Text
          if($this->HREF){
            $this->PutLink($this->HREF,$e);
          }elseif($this->ALIGN=='center'){
            $this->Cell(0,5,$e,0,1,'C');
          }else{
            $this->Write(5,$e);
          }
        }else{
          //Tag
          if($e[0]=='/'){
            $this->CloseTag(strtoupper(substr($e,1)));
          }else{
            //Extract properties
            $a2=explode(' ',$e);
            $tag=strtoupper(array_shift($a2));
            $prop=array();
            foreach($a2 as $v){
              if(preg_match('/([^=]*)=["\']?([^"\']*)/',$v,$a3)){
                  $prop[strtoupper($a3[1])]=$a3[2];
              }
            }
            $this->OpenTag($tag,$prop);
          }
        }
      }
    }
    public function OpenTag($tag,$prop)
    {
        //Opening tag
        if($tag=='B' || $tag=='I' || $tag=='U')
            $this->SetStyle($tag,true);
        if($tag=='A')
            $this->HREF=$prop['HREF'];
        if($tag=='BR')
            $this->Ln(5);

        if($tag=='HR')
        {
            if( !empty($prop['WIDTH']) )
                $Width = $prop['WIDTH'];
            else
                $Width = $this->w - $this->lMargin-$this->rMargin;
            $this->Ln(2);
            $x = $this->GetX();
            $y = $this->GetY();
            $this->SetLineWidth(0.4);
            $this->Line($x,$y,$x+$Width,$y);
            $this->SetLineWidth(0.2);
            $this->Ln(2);
        }
    }
  
  public  function CloseTag($tag)
    {
        //Closing tag
        if($tag=='B' || $tag=='I' || $tag=='U')
            $this->SetStyle($tag,false);
        if($tag=='A')
            $this->HREF='';
        if($tag=='P')
            $this->ALIGN='';
    }
  
   public function SetStyle($tag,$enable)
    {
        //Modify style and select corresponding font
        $this->$tag+=($enable ? 1 : -1);
        $style='';
        foreach(array('B','I','U') as $s){
          if($this->$s>0){
            $style.=$s;
          }
        }
        
        $this->SetFont('Arial',$style,12);
    }
  
   public function PutLink($URL,$txt)
    {
        //Put a hyperlink
        $this->SetTextColor(0,0,255);
        $this->SetStyle('U',true);
        $this->Write(5,$txt,$URL);
        $this->SetStyle('U',false);
        $this->SetTextColor(0);
    }
    
    
  }



  function DrawLine($pdf, $y){
		$pdf->SetLineWidth=0.4;
		$x1=10;
		$x2=$pdf->GetPageWidth()-10;
		$pdf->Line($x1, $y, $x2, $y);
	}

	function CenterText($text, $y, $pdf){
		$textWidth=$pdf->GetStringWidth($text);
		$pageWidth=$pdf->GetPageWidth();
		$pageHalf=floor($pageWidth/2);
		$textHalf=floor($textWidth/2);
		$x=$pageHalf-$textHalf;
		$pdf->Text($x, $y, $text);
	}

	function RightJustify($text, $y, $pdf){
		$textWidth=$pdf->GetStringWidth($text);
		$pageWidth=$pdf->GetPageWidth();
		$xPos=($pageWidth-$textWidth)-10;
		$pdf->Text($xPos, $y, $text);		
	}

  function PDFWrap($text, $maxwidth, $pdf){
      $text = trim($text);
      if ($text===''){
        return 0;
      }
      $space = $pdf->GetStringWidth(' ');
      $lines = explode("", $text);
      $text = '';
      $count = 0;
  
      foreach ($lines as $line){
        $words = preg_split('/ +/', $line);
        $width = 0;		
        foreach ($words as $word){
          $wordwidth = $pdf->GetStringWidth($word);
          if ($wordwidth > $maxwidth){
            // Word is too long, we cut it
            for($i=0; $i<strlen($word); $i++){
              $wordwidth = $pdf->GetStringWidth(substr($word, $i, 1));
              if($width + $wordwidth <= $maxwidth){
                $width += $wordwidth;
                $text .= substr($word, $i, 1);
              }else{
                $width = $wordwidth;
                $text = rtrim($text)."".substr($word, $i, 1);
                $count++;
              }
            }
          }elseif($width + $wordwidth <= $maxwidth){
            $width += $wordwidth + $space;
            $text .= $word.' ';
          }else{
            $width = $wordwidth + $space;
            $text = rtrim($text)."".$word.' ';
            $count++;
          }
        }
        $text = rtrim($text)."";
        $count++;
      }
      $text = rtrim($text);
      return $count;
    
  }
