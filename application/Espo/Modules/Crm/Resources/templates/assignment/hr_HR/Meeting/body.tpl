<p>Korisnik {{assignerUserName}} dodijelio vam je zapis vrste {{entityTypeLowerFirst}}.</p>
<p><strong>{{name}}</strong></p>
<p>Početak: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>Nadređeni zapis: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">Prikaži zapis</a></p>