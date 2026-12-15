<?php if(!isset($chapters)) exit; ?>
<svg id="world" viewBox="0 0 680 540" xmlns="http://www.w3.org/2000/svg" fill="none">
<defs>
    <linearGradient id="suit" x2=".7" y2="1"><stop stop-color="#83c8ff"/><stop offset=".28" stop-color="#4775ff"/><stop offset=".8" stop-color="#243cc4"/><stop offset="1" stop-color="#12216d"/></linearGradient>
    <linearGradient id="face" x2="1" y2=".45"><stop stop-color="#b55960"/><stop offset=".5" stop-color="#fb9976"/><stop offset="1" stop-color="#ffdcac"/></linearGradient>
    <linearGradient id="hair" x2=".4" y2="1"><stop stop-color="#48417b"/><stop offset=".48" stop-color="#222044"/><stop offset="1" stop-color="#100f2b"/></linearGradient>
    <linearGradient id="metal" x2=".9" y2=".7"><stop stop-color="#eefbff"/><stop offset=".23" stop-color="#7295ff"/><stop offset=".57" stop-color="#27367b"/><stop offset="1" stop-color="#76d6ff"/></linearGradient>
    <linearGradient id="pc" x1="0" y1="1" x2=".85" y2="0"><stop stop-color="#172357"/><stop offset=".68" stop-color="#354d9b"/><stop offset="1" stop-color="#7494fe"/></linearGradient>
    <linearGradient id="body" x2=".4" y2="1"><stop stop-color="#c4faff"/><stop offset=".15" stop-color="#61bbff"/><stop offset=".53" stop-color="#3676ff"/><stop offset="1" stop-color="#243bc8"/></linearGradient>
    <linearGradient id="danger" x2=".6" y2="1"><stop stop-color="#ffb39b"/><stop offset=".55" stop-color="#ff5376"/><stop offset="1" stop-color="#aa1948"/></linearGradient>
    <radialGradient id="bloom"><stop stop-color="currentColor" stop-opacity=".54"/><stop offset="1" stop-color="currentColor" stop-opacity="0"/></radialGradient>
    <pattern id="dots" width="23" height="23" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1" fill="#afcfff" opacity=".24"/></pattern>
    <filter id="blur" x="-80%" y="-80%" width="260%" height="260%"><feGaussianBlur stdDeviation="12"/></filter>
    <path id="spark" d="M0-10Q1-1 9 0Q1 1 0 10Q-1 1-9 0Q-1-1 0-10" fill="#a6dcff"/>
    <clipPath id="left-half"><path d="M-96-30H4L-9 16 8 25-7 46 4 87H-96Z"/></clipPath>
    <clipPath id="right-half"><path d="M96-30H3L-10 16 7 25-8 46 3 87H96Z"/></clipPath>
    <g id="pad">
        <rect x="-68" y="-20" width="136" height="99" rx="22" fill="#0b153d" opacity=".65"/>
        <rect x="-68" y="-26" width="136" height="99" rx="22" fill="inherit" stroke="#e1f7ff" stroke-opacity=".7" stroke-width="2"/>
        <path d="M-57-1Q-57-16-42-16H43" stroke="#fff" opacity=".55" stroke-width="3" stroke-linecap="round"/>
        <path d="M-6 28a12 12 0 1 1 12 0l3 16H-9Z" fill="#101942"/>
    </g>
</defs>
<ellipse cx="340" cy="275" rx="343" ry="257" fill="url(#bloom)" color="#254bcc"/>
<ellipse cx="356" cy="258" rx="287" ry="217" fill="url(#dots)"/>
<g id="orbit" stroke="#7eaaff" stroke-opacity=".22">
    <ellipse cx="344" cy="278" rx="301" ry="159" transform="rotate(-24 344 278)"/>
    <ellipse cx="344" cy="278" rx="318" ry="175" transform="rotate(-24 344 278)" stroke-dasharray="4 11"/>
    <circle cx="101" cy="258" r="5" fill="#82a4ff"/><circle cx="600" cy="175" r="4" fill="#75dfff"/>
</g>
<g id="stars"><use href="#spark" x="98" y="134"/><use href="#spark" x="365" y="73"/><use href="#spark" x="613" y="302"/><use href="#spark" x="538" y="462"/></g>
<ellipse cx="324" cy="459" rx="282" ry="32" fill="#010716" opacity=".7" filter="url(#blur)"/>
<path d="M61 440H612L561 466H122Z" fill="#1c2d61"/><path d="M61 440H612" stroke="url(#metal)" stroke-width="3"/>
<!-- Deniz -->
<path d="M105 439 82 301Q78 275 102 270L216 263Q241 263 244 289L270 439" fill="#0b122f" stroke="#475897" stroke-width="3"/>
<path d="M130 439 135 355Q139 317 186 308L245 305Q294 306 318 375L345 439Z" fill="url(#suit)"/>
<path d="M173 316Q147 303 161 289Q202 271 256 297L276 325 218 355Z" fill="#202f94" stroke="#587bff" stroke-width="4"/>
<path d="M198 255 197 311Q223 344 246 318L247 265Z" fill="url(#face)"/>
<path d="M197 279Q211 308 246 309L247 265Z" fill="#a5445e" opacity=".7"/>
<path d="M182 310Q216 346 251 323" stroke="#738aff" stroke-width="8" stroke-linecap="round"/>
<path d="M217 341v43m34-50 5 42" stroke="#bddeff" stroke-width="4" stroke-linecap="round"/>
<g id="head">
    <path d="M171 238Q149 175 189 151 242 121 280 167Q295 185 290 221L301 237Q303 244 290 246L286 269Q278 296 243 292L213 283Q177 270 171 238Z" fill="url(#face)"/>
    <path d="M160 245Q135 232 132 207Q114 201 124 172Q106 144 139 130Q139 104 174 111Q189 76 224 99Q257 85 272 111Q307 99 313 133Q327 155 302 174Q283 186 258 171Q239 191 206 179L198 221 180 244Z" fill="url(#hair)" stroke="#6d68b4" stroke-width="2"/>
    <path d="M148 148Q148 124 180 131Q190 104 216 115M241 119Q259 105 273 132" stroke="#7264af" opacity=".55" stroke-width="6" stroke-linecap="round"/>
    <ellipse cx="188" cy="233" rx="18" ry="21" fill="#f99578"/>
    <path d="M150 224Q136 155 183 130Q210 114 241 125" stroke="#101430" stroke-width="17"/>
    <path d="M145 220Q136 146 193 124" stroke="#9dbdff" stroke-width="5" stroke-linecap="round"/>
    <rect x="142" y="199" width="50" height="73" rx="23" fill="#10183d" stroke="#829cff" stroke-width="3"/>
    <rect x="135" y="206" width="40" height="60" rx="19" fill="url(#pc)" stroke="#4f7dff" stroke-width="3"/>
    <path d="M151 229v13m6-19v24m6-17v10" stroke="#9cf4ff" stroke-width="3" stroke-linecap="round"/>
    <g id="eyes" fill="#1b1934"><ellipse cx="239" cy="221" rx="6" ry="9"/><ellipse cx="277" cy="219" rx="5" ry="8"/>
        <circle cx="241" cy="218" r="2" fill="white"/><circle cx="279" cy="216" r="2" fill="white"/></g>
    <g stroke="#362340" stroke-linecap="round" stroke-width="5"><path id="brow1" d="M227 202Q237 195 248 201"/><path id="brow2" d="M268 201Q277 195 284 202"/>
    <path id="mouth" d="M244 258Q256 269 269 256"/></g>
    <ellipse cx="225" cy="243" rx="12" ry="6" fill="#f66b68" opacity=".54"/>
    <path id="tear" d="M239 232q-11 14 0 16 11-2 0-16" fill="#8ff1ff" opacity="0"/>
</g>
<g id="hands">
    <path d="M157 351Q127 423 193 418L295 416" stroke="#2036a5" stroke-width="52" stroke-linecap="round"/>
    <path d="M159 345Q127 411 194 409L282 407" stroke="url(#suit)" stroke-width="48" stroke-linecap="round"/>
    <path d="M279 393Q301 376 329 394L350 411Q351 419 336 416L311 409 281 423Z" fill="url(#face)"/>
    <path d="M277 389V423" stroke="#799cff" stroke-width="12" stroke-linecap="round"/>
</g>
<path d="M231 424H485L471 440H250Q231 440 231 424" fill="url(#metal)"/>
<path d="M309 424 343 308Q345 299 355 299H522Q532 299 529 312L498 424Z" fill="url(#pc)" stroke="url(#metal)" stroke-width="4"/>
<g transform="translate(418 362) skewX(-15)"><path d="M0-18 16-12V1Q16 10 0 19Q-16 10-16 1V-12Z" fill="#cae4ff"/><path d="M-5 6V-7H2a5 5 0 0 1 0 10H0" stroke="#4266c7" stroke-width="3"/></g>
<!-- Holografik kilit -->
<g id="lock">
    <ellipse rx="177" ry="162" fill="url(#bloom)" id="aura" color="#2875ff"/>
    <circle r="104" stroke="currentColor" stroke-width="1.5" opacity=".4" stroke-dasharray="2 7"/>
    <g id="shackle">
        <path d="M-41-12V-50a41 41 0 0 1 82 0v38" stroke="#101c50" stroke-width="24" stroke-linecap="round"/>
        <path d="M-41-15V-53a41 41 0 0 1 82 0v38" stroke="url(#metal)" stroke-width="18" stroke-linecap="round"/>
        <path d="M-44-35V-56Q-41-91-9-96" stroke="#edfcff" stroke-width="4" stroke-linecap="round"/>
    </g>
    <g id="halves" fill="url(#body)">
        <g id="left"><g clip-path="url(#left-half)"><use href="#pad"/></g></g>
        <g id="right"><g clip-path="url(#right-half)"><use href="#pad"/></g></g>
    </g>
    <g id="sparks" stroke="currentColor" stroke-width="4" stroke-linecap="round">
        <?php for($j=0;$j<12;$j++):?><path transform="rotate(<?=$j*30?>)" d="M0-111v-13"/><?php endfor?>
    </g>
</g>
<g id="cookie" opacity="0" fill="#81451e">
    <path d="M0-27Q-3-10 22-9Q32 17 6 26Q-23 30-27 1Q-27-25 0-27Z" fill="#ffb955" stroke="#ffe4a2" stroke-width="3"/>
    <circle cx="-13" cy="-7" r="4"/><circle cx="6" cy="9" r="5"/><circle cx="-11" cy="13" r="3"/><circle cx="13" cy="-25" r="4" fill="#ffce79"/>
</g>
<g id="label" transform="translate(457 258)">
    <rect x="-105" y="-24" width="210" height="48" rx="15" fill="#0a1434" stroke="currentColor" stroke-width="1.6"/>
    <text id="readout" y="6" fill="#eaf5ff" font-family="Manrope, sans-serif" text-anchor="middle" font-size="16" font-weight="800">••••••</text>
</g>
<g id="intruder" opacity="0">
    <circle r="40" fill="#451933" stroke="#ff8197" stroke-width="2"/>
    <path d="M-24 19Q-23-25 0-26Q23-25 24 19Z" fill="#131125" stroke="#df5678" stroke-width="2"/>
    <path d="m-13-3 7 3m19-3-7 3" stroke="#ff7483" stroke-linecap="round" stroke-width="5"/>
</g>
<g id="check" opacity="0">
    <circle r="27" fill="#59f3ca" stroke="#d1fff5" stroke-width="2"/>
    <path d="m-12 0 8 8 16-17" stroke="#093657" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
</g>
<g id="services" opacity="0">
    <?php foreach(['instagram','spotify','github'] as $j=>$app):?>
    <g id="app<?=$j?>">
        <rect x="-23" y="-23" width="46" height="46" rx="14" fill="#111b3a" stroke="#759dff" stroke-width="1.5"/>
        <image href="assets/apps/<?=$app?>.svg" x="-13" y="-13" width="26" height="26"/>
    </g>
    <?php endforeach?>
</g>
<g id="cipher" opacity="0" fill="#85f8ef" font-family="monospace" font-size="13">
    <?php for($j=0;$j<6;$j++):?>
        <text id="code<?=$j?>" x="<?=$j<3?307:565?>" y="<?=100+($j%3)*24?>">01101</text>
    <?php endfor?>
</g>
<g id="panel" opacity="0" font-family="Manrope,sans-serif">
    <rect x="-123" y="-77" width="246" height="154" rx="21" fill="#0a1531" stroke="#6b97fc" stroke-width="2"/>
    <circle cx="-96" cy="-50" r="5" fill="#65f1cb"/>
    <text x="-81" y="-44" font-size="16" font-weight="800" fill="#fff">Yönetim paneli</text>
    <path d="M-103-28H103" stroke="#304577"/>
    <?php foreach(['Üyeler','Kasa kayıtları','Giriş olayları'] as $j=>$title):?>
        <text x="-99" y="<?=-3+$j*29?>" font-size="14" fill="#d6e6ff"><?=$title?></text>
        <rect x="22" y="<?=-13+$j*29?>" width="77" height="9" rx="4" fill="#233258"/>
        <rect x="22" y="<?=-13+$j*29?>" width="<?=[42,69,26][$j]?>" height="9" rx="4" fill="url(#body)"/>
    <?php endforeach?>
</g>
</svg>
