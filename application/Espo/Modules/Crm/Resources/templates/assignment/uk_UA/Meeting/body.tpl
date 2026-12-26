<p>Користувач {{assignerUserName}} призначив вам запис типу «{{entityTypeLowerFirst}}».</p>
<p><strong>{{name}}</strong></p>
<p>Початок: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>Батьківський запис: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">Переглянути запис</a></p>