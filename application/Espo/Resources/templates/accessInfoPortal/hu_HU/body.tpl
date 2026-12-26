<h3>Az Ön hozzáférési adatai</h3>

<p>Felhasználónév: {{userName}}</p>
<p>{{#if password}}Jelszó: {{password}}{{/if}}</p>

{{#each siteUrlList}}
<p><a href="{{./this}}">{{./this}}</a></p>
{{/each}}