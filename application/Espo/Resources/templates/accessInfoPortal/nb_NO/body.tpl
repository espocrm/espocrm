<h3>Påloggingsinformasjon</h3>

<p>Brukernavn: {{userName}}</p>
<p>{{#if password}}Passord: {{password}}{{/if}}</p>

{{#each siteUrlList}}
<p><a href="{{./this}}">{{./this}}</a></p>
{{/each}}