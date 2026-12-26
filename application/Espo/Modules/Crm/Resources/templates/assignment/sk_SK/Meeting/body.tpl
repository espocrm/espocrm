<p>Používateľ {{assignerUserName}} vám priradil záznam typu {{entityTypeLowerFirst}}.</p>
<p><strong>{{name}}</strong></p>
<p>Začiatok: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>Nadradený záznam: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">Zobraziť záznam</a></p>