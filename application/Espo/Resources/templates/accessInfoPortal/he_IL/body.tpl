<h3>פרטי הגישה שלך</h3>

<p>שם משתמש: {{userName}}</p>
<p>{{#if password}}סיסמה: {{password}}{{/if}}</p>

{{#each siteUrlList}}
<p><a href="{{./this}}">{{./this}}</a></p>
{{/each}}
