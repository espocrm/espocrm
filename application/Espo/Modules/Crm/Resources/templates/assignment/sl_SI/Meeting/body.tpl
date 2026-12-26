<p>Uporabnik {{assignerUserName}} vam je dodelil zapis vrste {{entityTypeLowerFirst}}.</p>
<p><strong>{{name}}</strong></p>
<p>Začetek: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>Nadrejeni zapis: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">Prikaži zapis</a></p>