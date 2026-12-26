<h3>Τα στοιχεία πρόσβασής σας</h3>

<p>Όνομα χρήστη: {{userName}}</p>
<p>{{#if password}}Κωδικός πρόσβασης: {{password}}{{/if}}</p>

{{#each siteUrlList}}
<p><a href="{{./this}}">{{./this}}</a></p>
{{/each}}
