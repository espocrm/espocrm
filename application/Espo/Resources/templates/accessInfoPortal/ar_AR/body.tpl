<h3>بيانات الدخول الخاصة بك</h3>

<p>اسم المستخدم: {{userName}}</p>
<p>{{#if password}}كلمة المرور: {{password}}{{/if}}</p>

{{#each siteUrlList}}
<p><a href="{{./this}}">{{./this}}</a></p>
{{/each}}
