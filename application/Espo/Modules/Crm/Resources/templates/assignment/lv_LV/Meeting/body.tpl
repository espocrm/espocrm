<p>Lietotājs {{assignerUserName}} jums piešķīra šādu ierakstu (veids: {{entityTypeLowerFirst}}).</p>
<p><strong>{{name}}</strong></p>
<p>Sākums: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>Vecākieraksts: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">Skatīt ierakstu</a></p>