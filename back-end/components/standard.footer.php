<?php 

  function FooterHTML($Core){
    $copyYear=date('Y');
    $root=$Core->root;

    $footerLinks=json_decode($Core->GetSetting('footerLinks'), true);
    $socialIcons=json_decode($Core->GetSetting('socialIcons'), true);

    usort($footerLinks, function($a,$b){
      return $a['pos']<=>$b['pos'];
    });
    usort($socialIcons, function($a,$b){
      return $a['pos']<=>$b['pos'];
    });

    $footerLinks=json_encode($footerLinks);
    $socialIcons=json_encode($socialIcons);

    return <<<HTML

      <div id='app-footer' v-cloak class='footer text-center'>
        <!-- Social Icons -->      
        <div>
          <img 
            v-for='(social,socialId) in socialIcons'
            :key="'social-icon-id-'+socialId"
            :src="'$root/images/'+social.icon"
            :alt='social.title'
            class='social-icon'
            @click='openSocial(socialId)'
          />
        </div>
        
        <!-- Copyright  -->
        <div class='footer-copyright'>
          &copy; $copyYear Silversea Cruises LTD.
        </div>

        <!-- Footer links -->
        <!-- <div class='footer-links'>
          <span
            v-for='(footerLink, flId) in footerLinks'
            :key="'footer-link-id-'+flId"
          >
            <a 
              :href='footerLink.url'
              target='_blank'
              class='footer-link'
            >
              {{footerLink.title}}
            </a>
            {{flId<(footerLinks.length-1)?'|':''}}
          </template>
        </div> -->
        

        <!-- Footer logo -->
        <!-- <div class='footer-logo'>
          <img src='$root/images/assets/silversea-logo.png' class='footer-logo'/>
        </div> -->

        <hr style="background: #eaca96; width: 80%; height: 2px;"/>

        <div class='rcg-logo'>
          <img src='$root/images/assets/rcg-logo.png'/>
        </div>


        <div>
          <img 
            v-for='(logo,logoId) in footerLogos'
            :key="'footer-logo-id-'+logoId"
            :src="'$root/images/'+logo.img"
            :alt='logo.title'
            class='footer-logo-ext'
            @click='openLogoLink(logoId)'
          />
        </div>

      </div>


      <script>
        new Vue({
          el:'#app-footer',
          data:{
            socialIcons:$socialIcons,
            footerLinks:$footerLinks,
            footerLogos:[
              {url:'https://www.royalcaribbean.com/',img:'rci.png',title:"Royal Caribbean International"},
              {url:'https://www.celebritycruises.com/',img:'celebrity.png',title:"Celebrity Cruises"},
              {url:'https://www.silversea.com/',img:'silversea.png',title:"Silversea Cruises"},
              {url:'http://www.tuicruises.com/',img:'tui-logo.png',title:"TUI Cruises"},
              {url:'https://www.hl-cruises.com/',img:'hlc.png',title:"Hapaag Lloyd Cruises"}
            ]
          },
          methods:{
            openSocial(icon){
              var url=this.socialIcons[icon].url;
              window.open(url,'_blank');
            },
            openLogoLink(icon){
              var url=this.footerLogos[icon].url;
              window.open(url,'_blank');
            }
          }
        })
      </script>


HTML;
  }  