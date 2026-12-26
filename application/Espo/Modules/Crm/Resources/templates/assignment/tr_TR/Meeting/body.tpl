<p>{{assignerUserName}} size bir kayıt atadı ({{entityTypeLowerFirst}}).</p>
<p><strong>{{name}}</strong></p>
<p>Başlangıç: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>Üst Kayıt: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">Kaydı görüntüle</a></p>