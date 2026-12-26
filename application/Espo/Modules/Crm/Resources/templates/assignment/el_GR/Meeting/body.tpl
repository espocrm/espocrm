<p>Ο χρήστης {{assignerUserName}} σας ανέθεσε την εγγραφή τύπου {{entityTypeLowerFirst}}.</p>
<p><strong>{{name}}</strong></p>
<p>Έναρξη: {{#if isAllDay}}{{dateStartDate}}{{else}}{{dateStart}}{{/if}}</p>
{{#if parentName}}
<p>Γονική εγγραφή: {{parentName}}</p>
{{/if}}
{{#if description}}
{{markdownText description_RAW}}
{{/if}}
<p><a href="{{recordUrl}}">Προβολή εγγραφής</a></p>