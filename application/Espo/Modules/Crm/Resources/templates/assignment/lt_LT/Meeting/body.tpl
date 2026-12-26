<p>Naudotojas {{assignerUserName}} priskyrė jums šį įrašą (tipas – {{entityTypeLowerFirst}}).</p>
<p><strong>{{name}}</strong></p>
<p>Pradžia: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>Pirminis įrašas: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">Peržiūrėti įrašą</a></p>