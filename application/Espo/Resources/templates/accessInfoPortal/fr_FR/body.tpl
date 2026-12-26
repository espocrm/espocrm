<h3>Vos identifiants sont les suivants</h3>

<p>Nom d'utilisateur: {{userName}}</p>
<p>{{#if password}}Mot de passe: {{password}}{{/if}}</p>

{{#each siteUrlList}}
<p><a href="{{./this}}">{{./this}}</a></p>
{{/each}}