<p>Uživatel {{assignerUserName}} vám přiřadil záznam typu {{entityTypeLowerFirst}}.</p>
<p><strong>{{name}}</strong></p>
<p>Začátek: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>Nadřazený záznam: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">Zobrazit záznam</a></p>