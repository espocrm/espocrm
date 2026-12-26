<p>Użytkownik {{assignerUserName}} przypisał Ci rekord typu {{entityTypeLowerFirst}}.</p>
<p><strong>{{name}}</strong></p>
<p>Początek: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>Rekord nadrzędny: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">Zobacz rekord</a></p>