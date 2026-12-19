{{-- Giao diện chung cho trang đăng nhập chấm thi và trang nhập mã OTP. --}}
<style>
.judge-login-page{box-sizing:border-box;padding:28px;background:linear-gradient(#f5f7fbd9,#f5f7fbd9),url('/images/submissions/dong-son-drum-background.png') center/cover fixed;font-family:inherit}
.judge-login-page main{width:min(980px,100%);grid-template-columns:minmax(0,1.05fr) minmax(0,1fr);min-height:540px;border:1px solid #e1e7f0!important;border-radius:20px!important;box-shadow:0 24px 60px #0f214826}
.judge-login-intro{position:relative;isolation:isolate;justify-content:space-between;gap:32px;padding:40px;overflow:hidden;background:linear-gradient(150deg,#0a2a66,#0b3d91 55%,#1762e4)}
/* Họa tiết lục giác, cùng hình với banner trang chủ. */
.judge-login-intro::before,.judge-login-intro::after{content:"";position:absolute;z-index:-1;width:260px;height:225px;background:#ffffff12;clip-path:polygon(25% 0,75% 0,100% 50%,75% 100%,25% 100%,0 50%)}
.judge-login-intro::before{top:-70px;right:-80px}
.judge-login-intro::after{right:-60px;bottom:-110px;background:#ffffff0d}
.judge-login-intro>a.judge-login-logo{display:inline-flex;align-items:center;align-self:flex-start;max-width:100%;padding:10px 16px;border-radius:12px!important;background:#fff}
.judge-login-logo img{display:block;width:auto;max-width:100%;height:44px;object-fit:contain}
.judge-login-intro div>span{color:#ffb27d;font-size:13.5px;font-weight:700;letter-spacing:.08em;text-transform:uppercase}
.judge-login-intro h1{margin:10px 0 14px;color:#fff;font-size:34px;font-weight:800;line-height:1.25;text-wrap:balance}
.judge-login-intro p{max-width:40ch;color:#dbe6fb;font-size:15px;line-height:1.7}
.judge-login-intro ul{display:grid;gap:12px;margin:0;padding:0;list-style:none}
.judge-login-intro li{display:flex;align-items:center;gap:12px;color:#fff;font-size:14.5px;font-weight:600;line-height:1.5}
.judge-login-intro li i{flex:none;display:grid;place-items:center;width:36px;height:36px;border-radius:10px!important;background:#ffffff1f;font-size:15px}
.judge-login-page main>form{padding:44px}
.judge-login-page form h2{color:#0f2148;font-size:27px;font-weight:800;line-height:1.3}
.judge-login-page form>p{margin:8px 0 26px;color:#5b6577;font-size:14.5px;line-height:1.65}
.judge-login-page form>label:not(.judge-login-remember){gap:7px;margin-bottom:18px;color:#344054;font-size:14px;font-weight:700}
.judge-login-page form label input:is([type=email],[type=password],[type=text],[name=code]),.judge-login-page .judge-password-field input:is([type=password],[type=text]){box-sizing:border-box;width:100%;height:48px;padding:0 14px;border:1px solid #cfd8e5!important;border-radius:10px!important;background:#fff!important;color:#101828;font:inherit;font-size:15px;font-weight:500;outline:0;transition:border-color .2s,box-shadow .2s}
.judge-login-page .judge-password-field input:is([type=password],[type=text]){padding-right:50px}
.judge-login-page main form label input:is([type],[name]):hover{border-color:#9fb2cf!important}
.judge-login-page main form label input:is([type],[name]):focus{border-color:#0b3d91!important;box-shadow:0 0 0 3px #dbe6f7!important}
.judge-login-page form label input[name=code]{height:58px;font-size:26px;font-weight:800;letter-spacing:.35em;text-align:center}
.judge-login-page .judge-password-toggle{right:7px;border-radius:8px!important;color:#667085}
.judge-login-page .judge-password-toggle:hover{background:#eaf0fb;color:#0b3d91}
.judge-login-page .judge-password-toggle:focus-visible{outline-color:#0b3d91}
.judge-login-page form>button{height:50px;margin-top:8px;border-radius:10px!important;font:inherit;font-size:15.5px;font-weight:800;transition:background .2s}
.judge-login-page form>button:hover{background:#d95c12}
.judge-login-page form>button:focus-visible{outline:3px solid #ffd0b0;outline-offset:2px}
.judge-login-error{display:flex;align-items:center;gap:10px;margin-bottom:20px;padding:12px 14px;border:1px solid #fecdca!important;border-radius:10px!important;background:#fef3f2;font-size:14px;font-weight:600;line-height:1.5}
.judge-login-back{margin-top:22px;color:#5b6577;font-size:14px}
.judge-login-back:hover{color:#0b3d91}
@media(max-width:760px){
    .judge-login-page{padding:14px}
    .judge-login-page main{grid-template-columns:minmax(0,1fr);min-height:0;border-radius:16px!important}
    .judge-login-intro{gap:20px;padding:22px}
    .judge-login-logo img{height:34px}
    .judge-login-intro h1{margin:6px 0 0;font-size:24px}
    .judge-login-intro p,.judge-login-intro ul{display:none}
    .judge-login-page main>form{padding:26px 22px}
    .judge-login-page form h2{font-size:23px}
}
</style>
