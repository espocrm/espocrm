<h3>I tuoi dati di accesso</h3>

<p>Username: {{userName}}</p>
<p>{{#if password}}Password: {{password}}{{/if}}</p>

{{#each siteUrlList}}
<p><a href="{{./this}}">{{./this}}</a></p>
{{/each}}