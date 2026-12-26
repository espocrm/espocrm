<h3>Vaše prístupové informácie</h3>

<p>Používateľské meno: {{userName}}</p>
<p>{{#if password}}Heslo: {{password}}{{/if}}</p>

{{#each siteUrlList}}
<p><a href="{{./this}}">{{./this}}</a></p>
{{/each}}