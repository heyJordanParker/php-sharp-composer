# PHP# language specification

PHP# is a language that runs on PHP's engine and calls plain PHP freely. This file is the single source of truth for PHP# syntax and rules.

**No PHP# rule makes code write around how PHP# runs on PHP's engine.** A PHP# developer never needs to know what a PHP# construct compiles to. Plain PHP libraries are called as libraries.

**The correct architecture is the only way to write a PHP# program.** Agents write most code, and they repeat whatever the language allows. So PHP# leaves no shortcut to a worse codebase, such as a service locator, a dependency cycle or a check the compiler can't see. A feature exists only where PHP# has no correct way to do the job already. Plain PHP libraries and frameworks stay usable through one correct way at their boundary.

**PHP# has no nuance.** A program can do a thing or it can't. Agents judge badly, so no rule
leaves a choice to them.

**PHP# makes programs shorter.** A feature removes boilerplate and lowers the amount of code
a program needs.

**Explicit over implicit.** A program states what it uses and does. Where a declaration is
missing, the compile error names what to write.

[decisions/](decisions/) records why each rule was chosen.

- Every rule here traces to the Architect's ruling or to mainstream precedent.
- Only the Architect changes a rule.
- Proposals still waiting for his decision are listed under **Open** in their section.

## 1. Attributes

Write an attribute in square brackets above its declaration, as `[Test]`, with named arguments as `name: value`.

Attributes use square brackets, with these rules:

- several attributes in one bracket: `[Field("Name"), Searchable]`
- several brackets on one declaration
- positional and named arguments
- an argument is built from constants, as a constant's value is (section 2), or is a `new` of a class whose arguments are constants too, as PHP takes; PHP creates the object each time it reads the attribute, and an argument that runs code is a compile error
- no parentheses when there are no arguments: `[Searchable]`
- explicit targets, which name the part of the declaration a bracket goes on: `type:` on a type, `type:` or `event:` on an event, `method:` on a method, an operator, a named constructor, a lambda, an accessor or an observer, `param:` on a parameter and on the value `set` or `init` takes, `field:` on a field, a constant or an enum case, `property:` and `field:` on a property, and `param:`, `property:` and `field:` on a parameter that declares a property, a constructor's, an event's or a data case's, where an untargeted bracket goes on both the parameter and the property
- an attribute always describes a declaration, so a return value takes none, and `[return: NotNull]` is a parse error
- an attribute is data, built only from constants, so the constructor a PHP# attribute class runs, its own or one it inherits, the defaults of its parameters, and the initial values of the class and of each class it extends have no effect, and one that has an effect, as a plain PHP call whose `extern` line says `uses any` has, is a compile error that names it; so reading the attributes of a PHP# class with `attributes<T>()` is pure (section 25)
- on every declaration: a class, an interface, an enum and its cases, an event, a constant, a field, a property, an interface property, a method, an interface method with or without a default body, an operator, a named constructor, a parameter, a lambda written with parentheses, as in `[Searchable] (int n) => n * 2`, and an accessor, as in `[Searchable] get;`, a static or get-only auto-property's included
- on an `extern` line, whose attributes the plain PHP class, method or function it declares carries as its own, `type:` the one target of a class's line and `method:` of a method's or a function's (section 29)
- on `willSet` and `didSet`, whose attributes go on the `set` they run inside, after its own
- a type parameter takes no attributes, so `<[Marker] T>` is a parse error

<!-- example attribute-arguments: members -->
```csharp
[Field(label: "Name", render: Render.Heading, searchable: true)]
public string name { get; set; } = "";
```

<!-- example attribute-interfaces -->
```csharp
// app/Labeled.sharp
namespace App;

[Searchable]
public interface Labeled                  // compiles: on the interface
{
    [Field(label: "Name", searchable: true)]
    string label();                       // compiles

    [Field(label: "Title")]
    string title() => "Untitled";         // compiles: with a default body too

    [Field(label: "Size")]
    int size { get; }                     // compiles: on its property
}
```

<!-- example attribute-events -->
```csharp
// app/Paid.sharp
namespace App;

[Searchable]
public event Paid(int orderId);           // compiles: on the event
```

<!-- example attribute-constants-and-lambdas: members -->
```csharp
[Field(label: "Limit")]
public const int LIMIT = 3;                                        // compiles: on a constant

public Function<int(int)> twice() => [Searchable] (int n) => n * 2;  // compiles: on a lambda
```

<!-- example attribute-targets: members
private void touch() { }
-->
```csharp
[property: Field(label: "Total")]
public int total { [Searchable] get; [param: Field(label: "Amount")] set; } = 0;  // compiles: Searchable on get, Field on what set takes

public int count { [Searchable] get; } = 0;            // compiles: on the get of a get-only auto-property

public int level { get; set; [Searchable] didSet => this.touch(); } = 0;  // compiles: on the set didSet runs inside

[return: Searchable] public string label() => "";     // parse error
```

<!-- example attribute-type-parameters -->
```csharp
// app/Shelf.sharp
namespace App;

public class Shelf<[Searchable] TItem> { }    // parse error
```

<!-- example attribute-objects -->
```php
#[\Attribute(\Attribute::TARGET_ALL)]
final class Route { public function __construct(public string $path, public array $middleware = []) {} }

final class Throttle { public function __construct(public int $perMinute) {} }

#[\Attribute(\Attribute::TARGET_ALL)]
final class Type { public function __construct(public mixed $of, public bool $nullable = false) {} }
```

<!-- example attribute-objects -->
```csharp
// app/OrdersController.sharp
namespace App;

[Route("/orders", middleware: [new Throttle(perMinute: 60)])]         // compiles: Route receives a Throttle object
public class OrdersController
{
    [Type(of: [new Type(typeof(Order), nullable: true)])]             // compiles: Type receives a list holding one Type object
    public Order? order { get; } = null;

    [Route("/limited", middleware: [new Throttle(this.limit())])]     // compile error: an attribute argument is a constant or a new of constants, and this.limit() runs code
    public void limited() { }

    public int limit() => 60;
}
```

<!-- example attribute-data -->
```csharp
// app/Shop/Sampled.sharp
namespace App.Shop;

[Attribute]
public class Sampled
{
    public Sampled(public int rate { get; } = 1) { }              // compiles: the constructor has no effects
}
```

<!-- example attribute-data -->
```csharp
// app/Shop/Shuffled.sharp
namespace App.Shop;

[Attribute]
public class Shuffled
{
    public Shuffled(Random random) { random.nextInt(1, 6); }      // compile error: an attribute has no effects, and nextInt has the effect Random
}
```

Named arguments use `label: "Name"`, the same "name: value" form used everywhere in the language (section 16). `Label = "Name"` is not allowed.

## 2. Variables

Declare a local with `const`, and with `let` only when you assign it again.

Variables have no `$`. A local is declared with `let`, which can change, or `const`, which never changes: it is never reassigned, and a collection it holds is never changed in place.

<!-- example inferred-locals: statements
private Account account = new Account();
-->
```ts
const currency = this.account.currency;
let total = 0;
```

**A local can also be declared with its type written,** when the right side cannot say it, such as `null`. A typed local can be reassigned like `let`, and `const` can carry a type too.

<!-- example typed-locals: statements alone
public Plan plan() => new Plan();
-->
```csharp
let total = 0;              // type inferred, can be reassigned
Money? total = null;        // type written, can be reassigned
const plan = this.plan();   // type inferred, cannot be reassigned
const Plan plan = …;        // type written, cannot be reassigned
```

### `using` and disposable values

Write `using name = value;` for a value that must be released when you are done with it, such as a lock. Its block releases it, so you write no `finally`.

<!-- example guide-using -->
```csharp
public class Ticket : Disposable
{
    public void dispose() { }
}

public class Desk
{
    public int serve()
    {
        using ticket = new Ticket();

        return 1;                     // `ticket` is disposed here
    }
}
```

**A `using` local releases what its value holds when its block ends.** `using name = value;` declares a local that cannot be reassigned, whose value is a `Disposable`: the standard library's interface with one member, `void dispose();`. When the block ends, by a `return`, by reaching its end or by a throw, the block calls `dispose()` on the value. Several `using` locals in one block are disposed newest first. A `dispose()` may have any effect, and the method that declares a `using` local has the effects of its value's `dispose()` (section 29).

<!-- example using-locals -->
```csharp
public class Lease : Disposable
{
    public void dispose() { }
}

public class Report
{
    public int count()
    {
        using first = new Lease();
        using second = new Lease();
        return 2;                       // disposes `second`, then `first`
    }

    public int total()
    {
        using total = 3;                // compile error: A `using` local holds a `Disposable`, and the type of `3` is `int`.
        return total;
    }

    public void renew()
    {
        using lease = new Lease();
        lease = new Lease();            // compile error: Cannot assign to `lease`: it is declared with `using`, and its block disposes the value it holds.
    }
}
```

**A `Disposable` value has one owner,** which disposes it. A `new` of a `Disposable` class, or a call whose value is a `Disposable`, makes one, and one of four owners takes it there: a `using` local, the caller a `return` hands it to, a field of `this` in a class that is itself `Disposable`, or the container, through a module binding (section 32). Anywhere else it's a compile error, since nothing would dispose it. A local, field or parameter that holds one only borrows it, so reading it never moves the value.

<!-- example disposable-owners -->
```csharp
public class Lease : Disposable
{
    public void dispose() { }

    public static Lease take() => new Lease();                // compiles: its caller owns the lease
}

public class Renter : Disposable
{
    private Lease? lease = null;

    public void move() { this.lease = Lease.take(); }       // compiles: Renter is Disposable
    public void dispose() { this.lease?.dispose(); }
}

public class Agent
{
    public void show()
    {
        using lease = Lease.take();                           // compiles
        const held = lease;                                   // compiles: borrows it
        const lost = Lease.take();                            // compile error: `Lease.take()` makes a `Disposable`, and only its owner may hold it: a `using` local, a `return`, a field of a `Disposable` class, or a module binding.
    }
}
```

**A borrow of a `using` local can't leave the block that disposes it.** The local under another name, a lambda that reads it, and an object whose constructor keeps it in a field, or hands it to a constructor that does, all borrow it, and each is a compile error where it leaves the block: by a `return`, by a field, or by an assignment to a local declared outside the block. The local itself may be returned, and a value read from it, such as `lease.days()`, borrows nothing. A borrow inside the block compiles.

<!-- example borrowed-disposable -->
```csharp
public class Lease : Disposable
{
    public void dispose() { }

    public int days() => 3;
}

public class Report
{
    public Report(private Lease lease) { }

    public int days() => this.lease.days();
}

public class Desk
{
    public Report open()
    {
        using lease = new Lease();

        return new Report(lease);      // compile error: `new Report(lease)` keeps `lease` in a field, and `open` disposes it when its block ends.
    }

    public Function<int()> later()
    {
        using lease = new Lease();

        return () => lease.days();     // compile error: `() => lease.days()` reads `lease`, and `later` disposes it when its block ends.
    }

    public int inside()
    {
        using lease = new Lease();
        const report = new Report(lease);      // compiles: `report` stays in the block

        return report.days() + lease.days();   // compiles: a value read from `lease` borrows nothing
    }
}
```

### Parameters never change

Never assign to a parameter. Declare a local for the new value with `let`, and return it.

<!-- example guide-parameters: members -->
```csharp
public static int next(int n)
{
    let changed = n;
    changed = changed + 1;

    return changed;
}
```

**A parameter never changes,** as a `const` local never does. A method that should change its caller's collection is a `ref` extension (section 26), and one that computes a new value returns it.

<!-- example parameters-never-change: members -->
```csharp
public static void add(Map<string, List<string>> index, string name)
{
    index[name] = [name];        // compile error: `index` is a parameter, so it never changes, and its caller never sees this write. Change the caller's map with a `ref` extension, or return a changed copy.
}

public static int next(int n)
{
    n = n + 1;                   // compile error: `n` is a parameter, so it never changes. Declare a local: `let changed = n + 1;`
    return n;
}
```

**A local changed and never read is a compile error,** because its change goes nowhere.

<!-- example changed-never-read: statements -->
```csharp
const seen = [1];
seen.add(2);                     // compile error: `seen` is `const`, so the list it holds never changes. Declare it with `let` to change it.

let copy = seen;
copy.add(3);                     // compile error: `copy` is changed here and never read, so the change is lost.
```

### Keywords as names

Write a name that is no PHP# keyword. Where a local must be named like a keyword, write `@` before it, as `@match`.

<!-- example guide-keyword-names: statements -->
```csharp
const list = [1, 2, 3];
const @match = list.count();
```

**A PHP# keyword, such as `let`, `match` or `emit`, names a local only with `@` before it.** Every other word names one as it is, such as `empty`, `list` and `print`:

<!-- example keyword-names: statements -->
```csharp
const list = [1, 2, 3];     // compiles: PHP# has no list keyword
let empty = true;           // compiles
const print = "draft";      // compiles
const @emit = 1;            // compiles: @ makes a keyword a name
const match = 1;            // compile error: match is a keyword; write @match
const await = 1;            // compile error: await is a keyword; write @await
const @async = 1;           // compiles: async is a keyword too, and @ makes it a name
```

**`@this` is a name like any other,** and a bare `this` stays the object the method runs on. A name before `:` is never the object, so the named argument `this:` passes the parameter `@this`, as `class:` passes `@class`. PHP# has no other `@`: a call's failure is the value it returns (section 23).

**Any word, PHP# keywords included, names a method or a property with no mark,** because a member's name is written only after `.` or where it is declared. Locals, parameters, `catch` variables and pattern variables take a keyword's name with `@`, so a plain PHP method's `$event` parameter is `@event` in PHP#:

<!-- example keyword-members -->
```csharp
// app/Rule.sharp
namespace App;

public class Rule
{
    public bool match(string text) => !text.isEmpty();   // compiles: a keyword names a method
    public string event { get; } = "paid";               // compiles: and a property
}
```

<!-- example keyword-members: statements
Rule rule = new Rule();
-->
```csharp
rule.match("paid");                                 // true
rule.event;                                         // "paid"
const match = "paid";                               // compile error: match is a keyword; write @match
const @event = "paid";                              // compiles
```

**PHP# keywords are lowercase only.** `Self` (section 25) is the one capitalized keyword. A capitalized keyword is an ordinary name, so `class Event` and `class Struct` are valid. Where no such name exists, as for `TRUE` or `Return`, the error suggests the lowercase keyword:

<!-- example keyword-case -->
```csharp
// app/Struct.sharp
namespace App;

public class Struct { … }       // compiles: struct is a keyword, and Struct is a name
```

<!-- example keyword-case: statements -->
```csharp
const paid = true;              // compiles
const shipped = TRUE;           // compile error: no name TRUE exists; did you mean true?
Return;                         // compile error: no name Return exists; did you mean the keyword return?
```

### Constants

Write `const` for a value that is known before the code runs. A constant is built from literals and other constants.

<!-- example guide-constants -->
```csharp
public class Limits
{
    public const int PAGE = 50;
    public const int PAGES = Limits.PAGE * 4;
}
```

- In a class, `const` declares a constant. It is never reassigned, and its value is known before the code runs.
- These are removed:
  - `$$name` variable variables
  - `compact()`
  - `extract()`
  - `global`
  - superglobals such as `$_SERVER` and `$GLOBALS` (section 29)

**A constant's value is any expression built from constants:** literals, constants and enum cases read through their class name, a backed case's `value`, the `name` of a case of an enum whose cases carry no data, list and map literals, an index, a template of strings and numbers, `c ? a : b`, a `match` with constant arms, `(int)`, `(float)` and `(string)`, the operators, and a lambda that captures nothing. Any other expression runs code, as a call, a `new` and a template of an object's `toString()` do, so it is a compile error that names it, and a static field takes its place, since a static field's initial value may call code:

<!-- example constant-values
public static class Rates
{
    public static int current() => 3;
}

public class Money
{
    public int cents { get; }

    public Money(int cents) { this.cents = cents; }
}
-->
```csharp
namespace App.Trials;

public enum Plan : string {
    case Free = "free";
    case Pro = "pro";
}

public class Billing {
    public const int TRIAL_DAYS = 14;
    public const int GRACE_DAYS = Billing.TRIAL_DAYS > 7 ? 3 : 1;          // compiles: ? : on constants
    public const List<string> PLANS = ["free", "pro"];
    public const string FIRST_PLAN = Billing.PLANS[0];                     // compiles: an index into a constant
    public const string TRIAL_LABEL = `Trial: ${Billing.TRIAL_DAYS} days`; // compiles: a template of constants
    public const int PRICE_CENTS = (int)(9.99 * 100);                      // compiles: a cast of a constant
    public const Plan DEFAULT_PLAN = Plan.Free;                            // compiles: a case
    public const string DEFAULT_KEY = Plan.Free.value;                     // compiles: a case's value
    public const Function<int(int)> DOUBLE = (int x) => x * 2;             // compiles: a lambda that captures nothing
    public const string PLAN_LABEL = match (Billing.DEFAULT_PLAN) {        // compiles: a match on constants
        Plan.Free => "free plan",
        Plan.Pro => "paid plan",
    };
    public const int RATE = Rates.current();                               // compile error: a constant's value is known before the code runs, and Rates.current() runs code
    public const Money PRICE = new Money(999);                             // compile error: a constant's value is known before the code runs, and new Money(999) runs code
    private static int rate = Rates.current();                            // compiles: a static field's initial value may call code
    public static int current() => Billing.rate;
}
```

Plain PHP reads the same values, a `List` or `Map` constant as its PHP array (section 12):

<!-- example constant-values: statements -->
```php
App\Trials\Billing::PLANS;                                         // ["free", "pro"]
App\Trials\Billing::DEFAULT_PLAN === App\Trials\Plan::Free;        // true
```
<!-- run constant-values
import App.Trials.Billing;
import App.Trials.Plan;
Billing.GRACE_DAYS;                  // 3
Billing.FIRST_PLAN;                  // "free"
Billing.TRIAL_LABEL;                 // "Trial: 14 days"
Billing.PRICE_CENTS;                 // 999
Billing.DEFAULT_PLAN == Plan.Free;   // true
Billing.DEFAULT_KEY;                 // "free"
(Billing.DOUBLE)(4);                 // 8
Billing.PLAN_LABEL;                  // "free plan"
-->

A case is a constant also when other cases of its enum carry data, and a constant that holds it holds the one object the case is, so it is `==` to the case and `is` matches it:

<!-- example constant-data-cases: statements -->
```csharp
public enum Tier
{
    case Free;
    case Seats(int count);
}

public class Defaults
{
    public const Tier TIER = Tier.Free;                      // compiles: a case of an enum whose other cases carry data
}

Defaults.TIER == Tier.Free;                                  // true
Defaults.TIER is Tier.Free;                                  // true
```

A constant whose value reads its way back to it never gets a value, so it is a compile error that names the constants on the way:

<!-- example constant-cycle -->
```csharp
namespace App.Loops;

public class Loop {
    public const int C = Loop.D + 1;   // compile error: `Loop.C` refers back to itself through `Loop.D`
    public const int D = Loop.C + 1;   // compile error: `Loop.D` refers back to itself through `Loop.C`
}
```

An attribute argument, an enum case's value and a pattern's value take the same forms, and a parameter's default is any expression (section 7). An attribute argument also takes a `new` of a class with such arguments (section 1), and a pattern's value takes no lambda, since a function has no `==` (section 19). A lambda that captures a local or names `this` is a compile error that names what it captures.

## 3. Scope

Declare each local in the block that reads it, since its name ends at that block's `}`.

<!-- example guide-scope -->
```csharp
public class Sums
{
    public int of(List<int> values)
    {
        int total = 0;
        for (const value of values) {
            const doubled = value * 2;
            total += doubled;
        }

        return total;
    }
}
```

A name lives from its declaration to the `}` that closes its block.

- Each loop pass gets a fresh binding.
- A closure captures the variable itself, not a copy.
- An inner block cannot redeclare a name an outer block declares, and the checker rejects it before the code runs.
- A variable that `is not` creates stays in scope after an `if` whose block always exits (section 21).

## 4. Member access

Write `.` for every member, as `order.total` and `Math.max(a, b)`.

Every member access uses `.`. There is no `->` and no `::`.

<!-- example dot-access: statements
User user = new User();
string name = "Spring Sale";
-->
```csharp
user.name
Str.slug(name)
```

A class cannot declare a static member and an instance member with the same name, so `Link.name` always has exactly one meaning.

**A member of the same object is always written with `this.`** That holds for fields, properties and methods alike. A bare name is always a local, a parameter, a class or a constant, so any line read on its own shows whether it touches the object. Static members are written with the class name.

<!-- example this-members: statements in Checkout
public static int maximum { get; set; } = 10;
private int count = 0;
private Planner planner = new Planner();
string id = "order-1";
-->
```csharp
this.count += 1;
const plan = this.planner.plan(id);
Checkout.maximum;
```

**`Class.y` without a call always reads a static value:** a static property, a constant, an enum case, or a static method as a function value (section 14.3). A bare `Order.total` is never a property reference, which is written `nameof(Order.total)` (section 6.3).

## 5. Access modifiers

Write `private` for a member only its class uses, `internal` for one its namespace uses, and `public` for one used outside it.

<!-- example guide-access -->
```csharp
public class Till
{
    private int total = 0;

    public int add(int cents)
    {
        this.total = this.doubled(cents);

        return this.total;
    }

    private int doubled(int cents) => this.total + cents * 2;
}
```

| Modifier | Who can reach it |
|---|---|
| `private` | this class. This is the default for members outside an interface. |
| `protected` | this class and its subclasses, in any namespace |
| `internal` | this namespace and every namespace below it. This is the default for classes. |
| `public` | everyone |

- **A namespace's inside is its folder.** A file's namespace must match its path, so no file can declare its way into a namespace. Each folder below the project's namespace root names a part of the namespace, so a folder whose name a namespace can't take, such as `it's`, is a compile error that asks to rename it.
- **A member is never more visible than its class.**

### Members too wide or too narrow

Start every member as `private`, and widen it only when code outside reaches it. A member wider than its uses is a compile error, as a narrower one is.

<!-- example guide-narrowest -->
```csharp
public class Cart
{
    public int total(int cents) => this.rounded(cents);

    private int rounded(int cents) => cents - cents % 5;
}
```

- **Visibility is checked both ways.**
  - Too narrow is a compile error at the caller.
  - Too wide is a compile error in an application, for example a `public` member that nothing outside its namespace uses: "`Cart.recount` is public, and nothing outside `App.Shop` uses it." It runs in a project: a package whose `composer.json` does not say `"type": "library"`, a folder with no `composer.json` above it included, so no line left out turns the rule off. A library's members are used by the projects that install it, which the checker never sees, so it never runs there, nor on the standard library or a package installed in `vendor/`. A constructor is exempt: `new` calls it, so it reaches as far as its class.
  - A `public` member takes the narrowest access level that reaches every use, tried in the order `private`, `protected`, `internal`, and the error names it: "`Report.title` is public, and nothing outside `Report` and its subclasses uses it." with "Declare it `protected`, or, when a framework reaches it by name or by reflection, put an attribute whose class is marked `[DynamicallyAccessed]` on its class." The help names both fixes, since a member a framework calls by name throws at run time once it is narrowed. A member must be visible to each class that overrides it, so an override counts as a use from the overriding class, a subclass in another namespace included, which `protected` reaches and `internal` does not. A subclass outside the namespace and other code of the namespace together need `public`. A `virtual` or `abstract` member is never `private`, since a private member is never replaced, so one only its class uses is `protected`.
  - A `public` type is as wide as its uses, as a member is, so one that nothing outside its namespace uses is too wide, a class, an interface, a struct, an enum and an event alike: `public event Quiet(int id);`, which only `App.Shop` creates, is "`Quiet` is public, and nothing outside `App.Shop` uses it." with "Declare it `internal`, or, when a framework reaches it by name or by reflection, put an attribute whose class is marked `[DynamicallyAccessed]` on it." A use of the type or of a member of it counts, an `extends` or an `implements` included, and so do plain PHP calling one of its `[Export]` methods and a framework reading a marked attribute of the type or of one of its members. A module and an enum's case are exempt, since no code names them as types.
  - A use from plain PHP counts as one from PHP#, a callable array such as `[Carts::class, 'show']` included. A use from a test file, in a folder `composer.json` lists under `autoload-dev`, is no use of a class or member declared outside the test folders, for "too wide" and "Nothing uses" alike, since a deploy leaves the tests out: a public method only a test calls is too wide, and a class only tests use is unused. A helper only tests call belongs in the test folder. **Each reach the checker can't see counts as a use from outside any namespace,** for "too wide", "too narrow" and "Nothing uses" alike: a class that carries an attribute whose class is marked `[DynamicallyAccessed]`, with every public member it has, the ones it inherits included; a class that extends a class marked `[DynamicallyAccessed]` that is no attribute class, directly or not, with every public and protected method it declares, as Eloquent creates each model and calls its relations and accessors; a member that carries such an attribute, an `[Export]` method and a program's `main`, with its class; and, in a test folder, a class, since its test runner creates it, as `sharp test` creates a test class, and each method marked `[Test]`, which the runner calls. The framework that reads a marked attribute reaches the members it covers through reflection, as a router reaches a `[Route]` method, so `handle`, which `[Scheduled] public class Nightly : Sweep` inherits from `Sweep`, is not too wide. The mark says that reflection reaches the members it covers. It goes on a class, in its declaration, as `#[\Sharp\DynamicallyAccessed]` in a plain PHP library's source, or on an `extern` line of one (section 29), as `[DynamicallyAccessed] extern Model uses Database;`. On an attribute class it covers the classes and members that carry the attribute, and on any other class it covers each class that extends it. A test class needs no mark: `[Test] public void itLists()` in `public final class OrderTest` compiles, and a public method of a test class that carries no `[Test]` is still too wide. An `[Export]` method is exempt too, since plain PHP calls it through the global function it declares (section 23). Any other attribute, as PHP's `[Deprecated]`, `[Import]` or `[Key]`, says nothing about who uses the member, so the member is checked as one without it is. A public member only a view template uses is `internal`, since the checker never reads a template.

### Reach the checker can't see

Leave a member `public` when a framework or a plain PHP caller reaches it in a way the checker cannot see.

<!-- example guide-unseen-reach -->
```csharp
public class Hooks
{
    public string onSave() => "saved";
}
```

  - **`internal` on a class or a member a reach the checker can't see reaches is too narrow, a compile error at its declaration,** since that reach comes from outside any namespace, where the engine would throw when it runs. A class with no access modifier is `internal`, so a test class with no `public` is refused, and so is `[Route("/offers")] internal string list()`: "`CartOffer.offer` is internal, and the framework that `Model` declares reaches it from outside `App.Tenant.Store.Entities`, so it throws when it runs." with "Declare it public." The error names who reaches: "its test runner", "the framework that reads `Route`", "the framework that `Model` declares", "plain PHP's call of its `[Export]` function" or "the engine that runs the program". A member of an `internal` class reaches no further than its class, so the class is refused. A private method of a marked base class's subclass that no code uses is one the framework calls from the base class's code, as Eloquent calls an accessor, so it is refused with "Declare it protected." The engine's check at run time stays.

### `internal` at run time and unused classes

Use every class you write: create it, name it as a type, or bind it in a module. A class of an application that nothing uses is a compile error.

<!-- example guide-used-class -->
```csharp
public class Stamp
{
    public string mark() => "paid";
}

public class Receipts
{
    public string next() => new Stamp().mark();
}
```

- **The engine holds `internal` when the code runs.** Code reaches an `internal` member from the member's namespace and each namespace below it, as the class or function it runs in names that namespace, plain PHP and PHP# alike. A method's class names it, a function's own name does when it runs in no class, and a file's top-level code and a closure outside any class count as the global namespace, so a plain PHP script or a test's top-level code reaches only `public` members. A member is `internal` when it is written so, and so is a `public` member of an `internal` class, unless it replaces a member of a parent class or an interface that reaches further, since code reaches it through that member, as the checker allows. So a call, a property read or write, a constant, and a callable string or array that `call_user_func` or `Closure::fromCallable` resolves, made from anywhere else, throw `Error` that names the member and its namespace, as a private one's does: "Call to internal method App\Billing\Ledger::total() from App\Shop\Checkout, outside namespace App\Billing". So does `new` of an `internal` class: "Cannot instantiate internal class App\Billing\Ledger from App\Shop\Checkout, outside namespace App\Billing". The engine checks where it checks `private` and keeps the outcome where it keeps that one's, so a use it already allowed costs nothing more. An `internal set` holds each write to the namespace the same way, where PHP checks `protected(set)`: "Cannot modify internal(set) property App\Billing\Ledger::$views from App\Shop\Checkout, outside namespace App\Billing". `get_object_vars`, `var_export` and an array cast that plain PHP makes leave out an `internal` property its code doesn't reach, while `Json.encode` writes every one, by the standard library's own rules.
- **A class of an application that nothing uses is a compile error,** as a plugin nothing wires in never runs: "Nothing uses `Ghost`, so it never runs." A class is used when code outside it creates it, binds it in a module, names it as a type, extends or implements it, or names it in `typeof` or an attribute, and a use from plain PHP counts. It runs in a project, as the too-wide error does, so a library's classes are exempt. A class each reach the checker can't see covers counts as used, as does a class with a listener, a method written with `on` (section 15), which runs when its event is emitted with nothing wired by hand. A class a framework finds by scanning folders does not: the application binds it or names it. A module and an enum's case are exempt.
- **There is no named reach,** such as `internal(App\Tenant)`. A helper shared by sibling namespaces moves to their parent namespace.

### A public member names its types

Write the precise type of every `public` property, parameter and result, never `Any`.

<!-- example guide-public-types -->
```csharp
public class Lookup
{
    public string found(Map<string, string> names, string id) => names[id] ?? "";
}
```

- **A public member names its types.** The types of a `public` member's property, parameters and result hold no `Any`, `Any?` or `Object` at any depth, so an app's API states every type it takes and gives: `public Map<string, Any> checkoutPayload()` is a compile error, "`Store.checkoutPayload` is public, and a public member names its types: `Any` in `Map<string, Any>`." A type parameter is a named type, so `public T first<T>(List<T> items)` compiles. An interface's members count. An `internal` or private member and an `internal` class's members are exempt, and an override keeps its parent's types, so an override of a plain PHP method that takes `mixed` takes `Any?`. A value of an unknown shape is named by a struct that parses it (section 10). It runs in every project, a library's included, since it counts no use of the code, and it never runs on the standard library or on a package in `vendor/`.

### Tests after an edit

Run `sharp test` after an edit to run the tests it can reach, and `sharp test --all` to run every test.

```sh
sharp test
sharp test --all
```

**After an edit, `sharp test` runs the tests that can reach it** and says how many it skipped, and `sharp test --all` runs every one. A test is skipped when it passed and nothing it can run has changed since: the code its test method and class can reach, the services its modules give it, and each plain PHP file, each file of a linked package, sharp.toml, sharp.lock, composer.lock and the version of `sharp`. A test that failed, and one that reaches a real effect or plain PHP the project declares `uses any`, always runs, and `sharp test --filter` runs each test its name matches. `sharp test --watch` runs the tests again after each save, with every option it was started with, and with `--no-run` it checks and compiles them and runs none.

**A rule is a law when the checker can prove it, and a test otherwise.** A law covers every value, runs in the build and needs no data (section 28). The checker refuses a `[Test]` it can prove, with the error `test-a-law-proves`, which writes the law to use in its place. A rule about a `float`, a text's content or a stored row is a test. A `[Test]` with a check that compares text the code works out, such as `Expect.that(Date.ofEpochDay(0).toString() == "1970-01-01")`, is never tried as a law, while one that compares only text it writes out is.

- **A test that has to be skipped after an unrelated edit binds each effect it reaches to a fake,** as `singleton Clock = FakeClock;`, and names a library's effects in place of `uses any`. A test on a real database runs every time, so it holds only what the database itself decides, such as a constraint or row security.
- **PHP# makes no database for a test.** The test module binds the real one, as `singleton Database = new SystemPostgresDatabase(…);`. Tests run at the same time in several processes, so each test makes rows of its own, or a database of its own when it writes what every test reads.
- **`sharp test` starts one process for each processor of the computer.** `--threads 4` lowers it. Two checkouts of one app share none of PHP#'s files. They share the databases, caches and ports the app names, so an app with several checkouts takes those names from the checkout.

### Code a framework calls

Write a method or a property that only a framework calls as you write any other. It needs no extra declaration.

Code a framework calls needs no other declaration. `sharp test` calls a test method marked `[Test]`, and Eloquent creates each model and calls its relations and accessors once `Model` carries the mark (section 29):

<!-- example framework-test-method -->
```csharp
// tests/Feature/OrderTest.sharp
namespace Tests.Feature;

import Sharp.Testing.Expect;
import Sharp.Testing.Test;

public final class OrderTest {
    [Test]
    public void itLists() { Expect.that(this.one() == 1); }   // compiles: its test runner calls it, so it is not too wide
    private int one() => 1;
}
```

<!-- example framework-model -->
```csharp
// app/Offers/CartOffer.sharp
namespace App.Offers;

import Illuminate.Database.Eloquent.Casts.Attribute;
import Illuminate.Database.Eloquent.Model;
import Illuminate.Database.Eloquent.Relations.BelongsTo;

public final class CartOffer : Model {
    public BelongsTo<Offer, CartOffer> offer() => this.belongsTo(typeof(Offer));   // compiles: Model's framework calls it
    protected Attribute<string> label() => Attribute.make(get: (string value) => value.trim());   // compiles: so does this
}
```

**A test file, in a folder `composer.json` lists under `autoload-dev`, may declare the namespace it tests and reaches its `internal` members.**

<!-- example test-file-internal-access -->
```csharp
// tests/Feature/Entitlements/OwnersTest.sharp
namespace App.Shared.Entitlements;               // a test may declare what it tests

import Sharp.Testing.Expect;
import Sharp.Testing.Test;

public class OwnersTest
{
    [Test]
    public void itListsTheOwners() { Expect.that(new Owners().of(7).count() == 0); }   // compiles: internal reachable
}
```

**Production code can't use a class of a dev-only package,** since a production install leaves the package out. A dev-only package is one `composer.lock` lists under `packages-dev`, so PHPUnit installed through Pest counts, or, with no `composer.lock`, one `composer.json` lists under `require-dev`. In a `sharp.toml` project, it is one `sharp.lock` marks with features alone, which `sharp publish` leaves out, and the error names its tables: "a package only [feature.test.dependencies] lists, which sharp publish leaves out. Tests go in tests/." A PHP# file outside every `autoload-dev` folder that extends, implements, creates, names as a type, or calls a class of one is a compile error that says where tests go: "`OptInTest` extends `TestCase`, from phpunit/phpunit, a dev-only package that a production install leaves out. Tests go in a folder composer.json lists under autoload-dev, such as tests/." It runs in projects and libraries alike, since both ship without dev packages. A class it refuses for what it extends or implements gets no unused-class error too.

### Interface members and access

Write an interface's members with no access modifier. Each is public.

<!-- example guide-interface-members -->
```csharp
public interface Sender
{
    string channel { get; }

    void send(string message);
}
```

**An interface member is always public, so it takes no access modifier.** Writing one, `public` included, is a compile error:

<!-- example interface-members -->
```csharp
// app/Notifier.sharp
namespace App;

public interface Notifier
{
    string channel { get; }                 // compiles: public, as every interface member is
    void send(string message);              // compiles
    public void flush();                    // compile error: an interface member is always public, so write it with no access modifier
}
```

- **An interface member is as visible as its interface,** so an `internal` interface's members reach only what the interface reaches.
- **Interface members are exempt from the too-wide error,** because they have no narrower form.

## 6. Fields and properties

Declare state other code reads as a property with `{ get; set; }`, and state the class keeps to itself as a `private` field.

Fields and properties are separate concepts.

- **A field is storage.** It can only be `private` or `protected`. A field with no modifier is `private`. There are no public fields.
- **A property is the API.** It has `get` and `set` accessors. `get` reads at the property's access level, and `set` reaches the property's namespace at most (section 6.1).
- **A field or a constant declares one name.** `private int first, second;` is a compile error that says to declare each on its own line, so a member's type, initial value and attributes stay in one place.

<!-- example field-and-property: members -->
```csharp
Map<string, Plan> cache = [:];                                  // field
public int views { get; private set; } = 0;                     // auto-property
public string name { get; internal set => field = value.trim(); } = "";
public string slug => Str.slug(this.name);                      // computed
public int plans => this.cache.count();                          // reads the field
```

### Initial values

Write a field's or an auto-property's starting value after its declaration, as `= 0`.

**A field or an auto-property can have an initial value,** written after its declaration:

<!-- example initial-values: members -->
```csharp
Map<string, Plan> cache = [:];                                  // field
public int views { get; private set; } = 0;                     // auto-property
public List<Tag> tags { get; set; } = [];
public int plans => this.cache.count();                          // reads the field
```

Initial values run before the parent's constructor, in the order the members are declared, and can't read `this`.

**No code that can read the object runs before the object is built.** An initial value can't read `this`, it fills the storage without running a `set` body, constant or not, and observers wait until the constructor returns (section 6.2). Only a behavior's `set` processes an instance property's initial value, because a behavior never sees the object (section 6.4). A static's initial value fills its storage whatever its accessors and behaviors.

<!-- example initial-value-storage: members -->
```csharp
public string code { get; set => field = value.trim(); } = "  a  ";            // compiles: code starts as "  a  ", since set doesn't run
public string label { get; set => field = value.trim(); } = " b ".uppercase();  // compiles: a computed initial value fills the storage too
```

**A member has no implicit starting value, `null` included.** A `T?` member writes `= null` like any other starting value, and PHP# has no default filler, such as a zero or an empty value of the type.

**A field or a property with storage and no initial value must be set on every path through the main constructor.** This holds for every one, settable or get-only, nullable or not, as it does for a struct. Otherwise it is a compile error that names both fixes: an initial value, or setting it in the constructor.

<!-- example nullable-members -->
```csharp
// app/Profile.sharp
namespace App;

public class Profile
{
    private int? total = null;               // compiles: starts as null
    private int? count;                      // compile error: give count an initial value, or set it on every path through the constructor
    public string? nickname { get; set; }    // compile error: give nickname an initial value, or set it on every path through the constructor
    public string? note { get; }             // compiles: the constructor sets it once
    public string? memo { get; } = null;     // compiles: the initial value sets it once
    public string? handle { get; }           // compile error: give handle an initial value, or set it on every path through the constructor
    public int level { get; set; }           // compiles: the constructor sets it
    public int rank { get; set; }            // compile error: give rank an initial value, or set it on every path through the constructor

    public int? sum() => this.total;

    public Profile(string? note, bool claimed)
    {
        this.note = note;
        this.level = 1;
        if (claimed) { this.handle = "taken"; this.rank = 1; this.count = 1; this.nickname = "new"; }
    }
}
```

### `late` members

Write `late` on a property that code sets after the constructor, such as the id a database gives.

<!-- example guide-late -->
```csharp
public class Parcel
{
    public late int id { get; private set; }

    public void stored(int given)
    {
        this.id = given;
    }
}
```

**A `late` member may stay unset after the constructor.** It is an instance field or an instance property with storage and no initial value, and the constructor need not set it. A read before its first write throws an `Error` that names it as PHP# writes it, and plain PHP's `ReflectionProperty::isInitialized()` gives false until that write, so a framework that fills it after construction tells a value it loaded from one it never loaded, as an ORM fills a row after `new`. A `late` static, a `late` member with an initial value, and a `late` computed or `lazy` property are compile errors.

<!-- example late-members -->
```csharp
// app/Order.sharp
namespace App;

public class Order
{
    public late int id { get; private set; }               // compiles: the framework fills it after new
    public late string number { get; set; }                // compiles
    public late string? note { get; set; }                 // compiles: null is a loaded value, unset is not loaded
    public int attempts { get; set; } = 0;                 // compiles: an ordinary member keeps section 6's rule

    public late string status { get; set; } = "open";      // compile error: a late member takes no initial value
    public static late int count { get; set; }             // compile error: a static is never late
    public late string label => this.number;               // compile error: a computed property has no storage to leave unset

    public string title() => `Order ${this.number}`;        // compiles; throws an Error that names App.Order.number when it is read before it is set
}
```

Plain PHP sees PHP's own uninitialized typed property:

<!-- example late-members: statements -->
```php
$order = new App\Order();
$number = new ReflectionProperty(App\Order::class, 'number');
$number->isInitialized($order);      // false
$number->setValue($order, 'A-12');
$number->isInitialized($order);      // true
$order->title();                     // "Order A-12"
(new App\Order())->title();          // throws: "App.Order.number is read before its first write."
```

<!-- example late-test-fields -->
```csharp
// tests/CartTest.sharp
namespace Tests;

import Sharp.Testing.Expect;
import Sharp.Testing.Test;

public class CartTest
{
    private late List<string> items;                       // compiles: a test fills it before it reads it

    [Test]
    public void fillsItems() { this.items = ["tea"]; Expect.that(this.items.count() == 1); }
}
```

### Static fields and properties

Give every static field and property an initial value.

<!-- example guide-statics -->
```csharp
public class Visits
{
    private static int hits = 0;

    public static int limit { get; } = 10;

    public static int visit()
    {
        Visits.hits += 1;

        return Visits.hits;
    }
}
```

**A static field or property with storage needs an initial value, whatever its type,** so it holds a value of its type before any code reads it, the static constructor included.

**A static lives as long as the app runs, and its initial value runs once, when the app first uses its class's statics,** so it may be any expression. Under the CLI the app runs for one command. Under php-http each worker's app serves request after request, so each request sees what the last one left, until php-http takes a new compile, which starts a new app in each worker. A host that runs several workers runs one app in each. A get-only static is set only by its initial value and by its class's static constructor. In a class without a static constructor, a throw in an initial value reaches the code that first used the statics and runs nothing again. The static it left unset, and each after it whose initial value runs as code, throws an `Error` when it is read, or written with a compound assignment, `++` or `--`, until a write sets it, in a generic class too.

**Plain PHP reaches a static with an accessor body, a computed body or an observer only through a method,** because PHP has no hooks on a static property. Reading or writing it directly from plain PHP is PHP's access error.

<!-- example static-initial-values: members -->
```csharp
public static int hits { get; } = 0;             // compiles
private static int misses;                       // compile error: give misses an initial value
public static string? region { get; set; } = null;   // compiles: starts as null
public static string? zone { get; set; }         // compile error: give zone an initial value
public static List<int> sizes { get; } = [10, 25].map(size => size * 2);   // compiles: runs once, when the app first uses the class's statics
public static int limit { get; } = 10;           // compiles: get-only, set only by its initial value and the static constructor
```

**A static constructor, `static Rates() { … }`, sets up its class's statics.** It runs once, right after the statics' initial values, in the same first use of the class's statics, so it never runs while no code uses one: `new` and a constant read use no static. A use of a derived class's statics, its base class's included, runs the base class's static constructor first, then its own. It may fill several statics, and it may run setup that fills none. It writes its class's get-only statics too, and a lambda in it does not. The app runs it and no code calls it, so it takes no modifier but `static` and no parameters, and a class has at most one. Each type argument of a generic class runs it once, for its own statics (section 11). A long-running host keeps the statics between requests, so it runs the static constructor once for the app.

<!-- example static-constructor -->
```csharp
namespace App.Pricing;

public static class Rates
{
    private static Map<string, int> byCurrency = ["EUR": 92];
    private static int fallback = 100;
    public static string home { get; } = "";

    static Rates()                                       // compiles: runs once, right after the statics' initial values
    {
        Rates.home = "USD";                              // compiles: the static constructor sets a get-only static
        Rates.byCurrency[Rates.home] = 100;
        Rates.fallback = Rates.byCurrency[Rates.home] ?? 0;
    }

    public static int of(string currency) => Rates.byCurrency[currency] ?? Rates.fallback;
}
```
<!-- run static-constructor
import App.Pricing.Rates;
Rates.of("EUR");   // 92
Rates.of("GBP");   // 100
Rates.home;        // "USD"
-->

<!-- example static-constructor-limits: members in Ledger -->
```csharp
public static Ledger() { }       // compile error: a static constructor takes no modifier but static
static Ledger(int start) { }     // compile error: a static constructor takes no parameters, and a class has one
```

**A throw in a static constructor makes every later use of its class's statics throw.** With a static constructor, the statics' initial values run as its first part, so a throw in either reaches the code that first used the statics. Every later use, a read or a write, through the class or a class derived from it, throws an `InvalidOperationException` that names the class and the failure, and carries the failure as its previous throwable:

<!-- example static-constructor-failure -->
```csharp
namespace App.Feeds;

public static class Feed
{
    private static int polls = 0;

    static Feed()                                        // compiles
    {
        throw new IOException("offline");
    }

    public static int poll() => Feed.polls;
}
```
<!-- run static-constructor-failure
import App.Feeds.Feed;
Feed.poll();   // throws: "offline"
Feed.poll();   // throws: "The static constructor of App.Feeds.Feed threw Sharp.IOException: offline"
-->

### 6.1 Property features

Write a property as `public string name { get; private set; }`. Give only `set` or `init` a narrower access level.

<!-- example guide-property -->
```csharp
public class Article
{
    public Article(public string title { get; }) {}

    public int views { get; private set; } = 0;

    public string label => `${this.title}: ${this.views}`;

    public void read()
    {
        this.views += 1;
    }
}
```

A PHP# property has these features:

- auto-properties
- a separate, narrower access level for `set` and `init`
- get-only properties, which are set in the constructor
- `init`, which allows a set only while the object is being created
- computed properties, written `=> expr`
- accessor bodies, which use `field` for the hidden storage and `value` for the incoming value
- `required`, which the checker enforces wherever the object is created
- properties in interfaces, abstract properties, and overrides
- Reflection that tells fields from properties

**Only `set` and `init` take an access level of their own,** narrower than the property's. `get` reads at the property's level, so an access level on it is a compile error. A property read only inside its class is read through a method there.

<!-- example access-on-get: members -->
```csharp
public int views { get; private set; } = 0;     // compiles: set is narrower than the property
public int score { protected get; set; } = 0;   // compile error: only set and init take an access level; read score inside the class through a method
```

**A `set` reaches its own namespace at most,** so code outside a namespace never changes the state of its classes. A `set` with no access level reaches the namespace and every namespace below it, or the property's own level where that is narrower, and `private set` narrows it to the class. `public set` and `protected set` are compile errors. Reads stay at the property's level, and a static property follows the same rule. A write from another namespace is a compile error at the write, which names the namespace, in plain PHP files too, since plain PHP that uses PHP# code follows PHP#'s rules. `init` keeps the property's level, so `new` with an object initializer and `with` set it from anywhere (section 16). The `set` runs as PHP's public set, so reflection's `ReflectionProperty::setValue` still writes it, and the checker holds code to the namespace at compile time:

<!-- example set-reach -->
```csharp
// app/Shop/Payments/Transaction.sharp
namespace App.Shop.Payments;

public class Transaction
{
    public string status { get; set; } = "open";       // compiles: set reaches App.Shop.Payments
    public string note { get; init; } = "";             // compiles: init keeps public
    public int attempts { get; public set; } = 0;       // compile error: a set reaches its own namespace at most
}
```

<!-- example set-reach -->
```csharp
// app/Web/Page.sharp
namespace App.Web;

import App.Shop.Payments.Transaction;

public class Page
{
    internal Transaction show(Transaction transaction)
    {
        transaction.status = "paid";                    // compile error: Transaction.status is set only inside App.Shop.Payments
        return new Transaction { note: "web" };         // compiles: init sets it from anywhere
    }
}
```

#### `get` bodies and accessor effects

Write a `get` body that only reads and computes. Put anything with an effect, such as a query or a log line, in a method.

<!-- example guide-get-body -->
```csharp
public class Basket
{
    private int cents = 0;

    public int total => this.cents + this.cents / 5;

    public void add(int price)
    {
        this.cents = this.cents + price;
    }
}
```

**A `get` body reaches no effect and never writes `this`.** Reading data never has an effect, so a read never queries the database or reads the clock (below). Writing a field of `this`, or calling a method on `this` that writes one, is a compile error that names the write. A `lazy` property still keeps its computed value (section 6.5), because that write is the language's, not the body's.

A getter promises less than a method marked `readonly` (section 13): it may call a plain PHP method, and a PHP# method not marked `readonly` that writes nothing of `this`.

<!-- example getter-writes: members
private int reads = 0;
public int count() { this.reads = this.reads + 1; return this.reads; }
-->
```csharp
public int next => this.reads + 1;                                              // compiles: it reads this
public int bumped { get { this.reads = this.reads + 1; return this.reads; } }  // compile error: a getter never writes this, and bumped writes reads
public int counted => this.count();                                             // compile error: count writes reads, and a getter never writes this
```

**A property's accessors reach no effect.** Building and reading data never has an effect, as Haskell's data is built, read and updated purely. A `get` body, a `lazy` body (section 6.5), a `set` body, an `init` body, a behavior's `get` and `set` (section 6.4) and an observer (section 6.2) reach no effect, whether or not anything builds the object, so a reader knows a read or a write does no I/O. An accessor that reaches one is a compile error at the call that leads to it: "`Ledger.loaded`'s `get` calls `Audit.count`, which has the effect `Database`, and a property's read has no effects.", or "`Ledger.total`'s `set` calls `Audit.record`, which has the effect `Database`, and a property's write has no effects.", with "Write it as a method." as the help. A read or a write with an effect is a method, which has the effect, as any method may.

<!-- example write-effects -->
```csharp
// app/Shop/Ledger.sharp
namespace App.Shop;

import Audit;                                                     // plain PHP: extern Audit uses Database;

internal final class Ledger
{
    internal int total { get; set { Audit.record("total"); field = value; } } = 0;   // compile error: Ledger.total's set calls Audit.record, which has the effect Database, and a property's write has no effects. Write it as a method.
    internal int seen { get; set; didSet => Audit.record("seen"); } = 0;              // compile error: Ledger.seen's didSet calls Audit.record, which has the effect Database, and a property's write has no effects. Write it as a method.
    internal int counted { get; set; } = 0;
    internal void count(int n) { this.counted = n; Audit.record("counted"); }       // compiles: effect Database, as any method has it
    internal int loaded => Audit.count();                                            // compile error: Ledger.loaded's get calls Audit.count, which has the effect Database, and a property's read has no effects. Write it as a method.
    internal lazy int cached => Audit.count();                                       // compile error: Ledger.cached's get calls Audit.count, which has the effect Database, and a property's read has no effects. Write it as a method.
    internal int load() => Audit.count();                                            // compiles: effect Database, as any method has it
}
```

#### Overriding a plain PHP property

Write `override`, the type and the parent's access level or a wider one, as `protected override string? table { get; set; } = "orders";`.

<!-- example guide-property-override -->
```csharp
import Illuminate.Database.Eloquent.Model;

public class Order : Model
{
    protected override string? table { get; set; } = "orders";

    public override bool timestamps { get; set; } = false;
}
```

**A class overrides a plain PHP parent's property with a property** marked `override`, and it writes the type like every PHP# property. Eloquent's `$table`, `$fillable` and `$timestamps` are overridden this way:

<!-- example plain-php-property-override: alone -->
```csharp
namespace App.Store;

import Illuminate.Database.Eloquent.Model;

public class Order : Model
{
    protected override string? table { get; set; } = "orders";                    // compiles: fits Model's @var string|null
    protected override List<string> fillable { get; set; } = ["number", "total"]; // compiles
    public override List<string> with { get; set; } = ["customer"];               // compiles: an override may widen protected to public
    public override bool timestamps { get; set; } = false;                        // compiles

    protected override table { get; set; } = "orders";                            // compile error: write the type
    protected override string? table { get; set; } = 5;                           // compile error: 5 is not string?
    protected override int timestamps { get; set; } = 0;                          // compile error: Model's timestamps is bool
    protected override List<string> fillable { get; set; } = this.columns();      // compile error: an initial value can't read this
    public override bool timestamps = false;                                      // compile error: PHP# has no public fields; write a property
    protected string? table { get; set; } = "orders";                             // compile error: Model declares table; write override
    protected override string? table { get; } = "orders";                         // compile error: Model's own code writes table, so its override has set
    public override bool timestamps { get; private set; } = false;                // compile error: timestamps is set at public in Model
}
```

- **The written type must fit the parent's.** When PHP declares the parent's property with no type, the written type must be assignable to the parent's `@var` type, or to anything when there is no `@var`. The engine drops the written type when the class links, because PHP refuses a typed redeclaration there. When PHP declares the parent's property with a type, the written type must be assignable to it, as `string` is to `string?`. The property keeps the parent's type when the class links, and each write is checked against the written type, so a `null` the parent's code writes to a `string` override is a `TypeError`.
- **The access level is written, and is the parent's or wider,** as PHP lets an override widen it: `protected` in `Model` may be `public`, as `with` is above, and `public` stays `public`, as `timestamps` does. The override's `set` keeps the parent's, since PHP refuses to narrow it, so code of any namespace writes it, and `timestamps { get; private set; }` is an error.
- **The override has `set`.** The parent's own code writes the property at any time, as Eloquent's `setTable` writes `table`, so a get-only override or one with `init` is an error. The override may give `get` and `set` bodies.
- **The initial value runs before the parent's constructor and can't read `this`** (section 6), so a parent's constructor that reads the property, as Eloquent's does, sees it.
- **A PHP# parent's `protected` field is overridden the same way,** by a property measured against that field. A PHP# property is closed unless it is `virtual` or `abstract`, as a method is (section 22), and a field has no `virtual`, so a `protected` field is always open.

**An override stays open to the subclasses below it until `final override` closes it,** as an override method does (section 22), since a class is open unless it is `final`. `final` goes on a property only with `override`, and on no field, which overrides nothing. No subclass replaces a closed override, so `fields()` gives its storage (section 25), and an override of it below is a compile error: "`OpenLeaf.content` is `final`, so no subclass replaces it."

<!-- example final-override-property -->
```csharp
// app/Base.sharp
namespace App;

public abstract class Base
{
    public abstract string content { get; }
}
```

<!-- example final-override-property -->
```csharp
// app/OpenLeaf.sharp
namespace App;

public class OpenLeaf : Base
{
    public final override string content { get; set; } = "x";   // typeof(OpenLeaf).fields() gives its storage
}
```

### 6.2 Change observers

Write `didSet` on a property to run code after each write, and `willSet` to run it before. Neither may have an effect.

<!-- example guide-observer -->
```csharp
public class Meter
{
    private int writes = 0;

    public int level { get; set; didSet => this.count(); } = 0;

    private void count()
    {
        this.writes += 1;
    }
}
```

`willSet` runs before a write, and `didSet` runs after it. An observer is part of the write, so it has no effects (section 6.1): `didSet => Audit.record("seen")` is a compile error, and a write that must record runs through a method.

**Observers run only once the object is built,** on every write after its constructor and any object initializer have finished, and also when the value is unchanged. The initial value runs none, and neither does a write while a constructor, a named constructor or an object initializer runs, a method it calls included. `set` and `init` bodies still run for those writes. A `with` copy is a new object being built, so the values it is written with run none either. A static's initial value runs none, and every later write does. Both observers see `value`, the written value, and `field`, the stored one: `willSet` reads the value the write replaces, and `didSet` the value it stored. Beside a `set` body, the order is `willSet`, the `set` body, then `didSet`. An observer runs inside `set`, so a property with one needs `set`.

**`willSet` cannot change or stop the write.** A `return` in it ends `willSet`, and the write still runs, so it returns no value, and a `return` that would leave a `finally` block is a compile error, as is each jump out of one. Writing `value` in it is a compile error, and so is returning in a `set` body before `didSet`:

<!-- example change-observers: members
private void touch() { }
-->
```csharp
public string name { get; set; didSet => this.touch(); } = "";    // compiles: didSet runs on each write once the object is built
public int level { get; set; willSet { if (field != value) { this.touch(); } } } = 0;   // compiles: field is the value the write replaces
public int limit { get; set; willSet { if (field == value) { return; } this.touch(); } } = 0;   // compiles: return ends willSet, and the write runs
public int total { get; set; willSet { value = 0; } } = 0;        // compile error: willSet cannot change value
public int count { get; didSet => this.touch(); } = 0;            // compile error: didSet needs set
```

### 6.3 Typed property references

Write `nameof(Order.total)` where code needs a member's name as a string. A misspelled or removed member is then a compile error.

<!-- example guide-nameof -->
```csharp
public class Order
{
    public int total { get; set; } = 0;

    public string column() => nameof(Order.total);
}
```

`nameof(Order.total)` names a property, a field or a method that `Order` declares or inherits, instance or static, readable where `nameof` is written, and gives its name as a string. It names a case of an enum the same way, as `nameof(Audience.Owner)` is `"Owner"`. The reference is typed, and the checker rejects a misspelled or removed member wherever it is used. It sits beside `typeof(Order)` (section 25).

**`nameof(Order.total)` has the type `keyof Order`,** the names of `Order`'s readable members (section 11). A `keyof Order` is a `string`, so it goes wherever a string goes: a `string` parameter, a template, a `Map` key and `==`. A `keyof Order` parameter takes only a member name, so a raw string is refused, and a typo fails the build where the name is written:

<!-- example property-references: statements
Query<Order> query = new Query<Order>();
-->
```csharp
query.orderBy(nameof(Order.total));   // compiles: nameof(Order.total) has type keyof Order
query.orderBy("total");               // compile error: a string isn't a keyof Order
query.orderBy(nameof(Order.totl));    // compile error: Order has no property totl
query.orderBy(Order.total);           // compile error: Order.total reads a static value, and total is an instance property
string message = `${nameof(Order.total)} is invalid`;   // compiles: a keyof Order is a string
```

A bare `Order.total` is never a property reference, so `Class.y` always reads a static value (section 4).

**A method's name passes to a router or an action lookup the same way,** so a rename breaks the build instead of the request:

<!-- example method-names -->
```csharp
// app/OrdersController.sharp
namespace App;

public class OrdersController
{
    public string index() => "orders";
    public string show(int id) => `order ${id}`;
    private string audit() => "audit";
    public string log() => this.audit();
}
```

<!-- example method-names: statements
import Illuminate.Database.Eloquent.Model;
-->
```csharp
nameof(OrdersController.index);    // "index"
nameof(OrdersController.show);     // "show"
nameof(OrdersController.indx);     // compile error: OrdersController declares or inherits no property, field, method or enum case indx
nameof(OrdersController.audit);    // compile error: audit is private, so nameof can't name it here
nameof(Model.save);                // "save": a method of a plain PHP class
```

Plain PHP sees the string, so a framework resolves `"index"` as it resolves any action name.

### 6.4 Reusable property behaviors

Name a property's behaviors in a clause after it when several properties read or write the same way.

A clause after the property names its behaviors. It reads as "get/set via Trimmed".

<!-- example property-behaviors: members -->
```csharp
public string name { get; set; } via Trimmed, Tracked = "";
```

A behavior implements `get` and `set` once, as a class that implements the standard library's `Behavior<T>` for the property's type:

<!-- example behavior-class -->
```csharp
namespace App.Text;

import Sharp.Behavior;

public class Trimmed : Behavior<string>
{
    public string get(string value) => value;          // a read returns what is stored
    public string set(string value) => value.trim();   // a write stores the trimmed text
}
```

- A behavior is a class that implements `Behavior<T>` for the property's type, and its constructor takes no arguments. A behavior for another type, an interface, an abstract class, or a constructor that needs an argument is a compile error.
- `via` names a type, so a generic behavior takes its type arguments as every type does (section 11): `via Logged<string>` creates each behavior as `new Logged<string>()`.
- A behavior's `get` and `set` are the property's accessors. Its `get` and its `set` reach no effect, as no read or write does (section 6.1). `set` may write the behavior's own fields, and `get` writes none, as no `get` body writes `this` (section 6.1).
- `via` goes on an auto-property with `get; set;`, an instance or a static one. A property in an interface or an `abstract` one has no storage to run around, and one with an accessor body already says how it reads and writes, so each is a compile error.
- Each object creates its own behaviors with `new` when it is constructed, before any initial value, and keeps each one in a hidden slot. A copy made with `with`, or with plain PHP's `clone`, creates its own too, so two objects never share a behavior's state. A static property's behaviors belong to its class, which creates them on the property's first read or write and keeps them for the host's app lifetime, as a `static lazy` value is kept (section 6.5). A generic class keeps them for each type argument, as it keeps each static. A static's initial value fills its storage without running `set`, as section 6.2 says, so its behaviors' `set` runs on each later write.
- A write runs each behavior's `set` in the order they are written, then stores the result. A read runs each behavior's `get` the other way, so the first behavior wraps the rest. An instance property's initial value is a write, so it runs through each `set`, which never sees the object (section 6).

### 6.5 `lazy`

Write `lazy` on a property whose value is computed once, on its first read.

`lazy` is a modifier, not a behavior. A lazy property computes its value on the first read, then keeps it and never recomputes it. `static lazy` computes once for the host's app lifetime, the lifetime of a `singleton` (section 32).

<!-- example lazy-property: members
private Planner planner = new Planner();
private int id = 1;
-->
```csharp
public lazy Plan plan => this.planner.plan(this.id);
```

A `lazy` body reaches no effect, as no read does (section 6.1), so one that runs a database query is a compile error, and a value that needs one is a method's. Like every `get` body, it never writes `this` (section 6.1). It may read properties that can change later. The value is computed once and kept, even if those inputs change. A value that must follow its inputs is a plain computed property (`=> expr`).

- **A body that throws keeps nothing,** so the next read runs it again.
- **A copy made with `with` keeps no `lazy` value,** because it is a new value whose inputs may differ. Its first read computes each `lazy` property again.

### 6.6 Indexers

Declare an indexer for a class that code reads or writes as `cart[0]`.

An indexer is a property that takes a parameter: `cart[0]` runs its `get`, and `cart[0] = line` its `set`, whose `value` is the value written. `cart[0] ?? fallback` and `cart[0] += 1` go through `get` and `set` as they do for a property:

<!-- example indexers: members
private List<Line> lines = [];
-->
```csharp
public Line this[int index]
{
    get => this.lines[index];
    set => this.lines[index] = value;
}
```

- **It follows a property's rules.** `get` alone is read-only, so writing it is a compile error, an interface declares one with `get;` and `set;`, and a struct's has no `set`, because a struct never changes (section 10).
- **It takes one parameter,** of any type. An indexer is never `static`, and only a class's `set` takes a modifier, `private`.
- **It runs as PHP's `ArrayAccess`,** so plain PHP's `$cart[0]`, `isset($cart[0])` and `$cart[0] = $line` reach it, each checked against its types. `isset` is true when `get` gives a value that is not null, and `unset($cart[0])` throws `InvalidOperationException`, since an indexer has no unset.

## 7. Methods

Write a method as its modifiers, then the return type, then the name. There is no keyword.

The return type comes first, and there is no keyword. Every declaration has the same order: modifiers, then the type, then the name.

<!-- example method-declarations: members
private int a = 1;
private int b = 2;
-->
```csharp
public Plan plan(Order order) { … }
public int total() => this.a + this.b;
public T first<T>(List<T> items) { … }
```

### Any number of arguments

Write `int ...values` for a parameter that takes any number of arguments, and read `values` as a `List<int>`.

**A method can take any number of arguments** with PHP's `...`. The parameter is written `int ...values`, and `values` arrives as a `List<int>`. A call spreads an existing list with `...list`.

<!-- example variadic-parameters: statements in Money
List<int> prices = [900, 2900];
-->
```csharp
public static int sum(int ...values) { … }

Money.sum(1, 2, 3);
Money.sum(...prices);    // spreads an existing list
Math.max(0, ...prices);  // into the standard library too. The 0 gives max a value when prices is empty
```

- `...` is allowed only on the last parameter.
- A spread works the same into PHP# methods and into plain PHP.
- Only a `List` spreads into a call. Spreading a `Map` into a call is a compile error (section 12).
- An override of a method declared with `...` writes that parameter as `string ...parts`, or as the `List` it arrives as, `List<string> parts`. Either way it is the variadic parameter, so a call passes it any number of arguments, and the PHP the override compiles to keeps the `...` PHP requires.

**A spread of unknown length fills only a `...` parameter,** because the checker can't know which other parameters a list of unknown length fills. A list literal's length is known, so its spread fills parameters as its elements written out do. Any other list's spread may start only at the `...` parameter. Anywhere else, a parameter with a default included, it is a compile error that names the parameters it may not fill:

<!-- example spread-of-unknown-length: statements in Pairs
List<int> numbers = [900, 2900];
List<string> tags = ["vip"];
List<Position> positions = [];
-->
```csharp
public static List<T> pair<T>(T a, T b) => [a, b];
public static int tagged(int count, string ...tags) { … }
public static void logSlow(string message, Position caller = Position.current()) { }

Pairs.pair(...numbers);               // compile error: numbers may not fill a and b. A spread of unknown length fills only a ... parameter
Pairs.pair(...[900, 2900]);           // compiles: a list literal's length is known
Pairs.logSlow("slow", ...positions);  // compile error: positions may not fill caller
Pairs.tagged(...tags);                // compile error: tags may not fill count
Pairs.tagged(1, ...tags);             // compiles
Math.max(0, ...numbers);              // compiles: into plain PHP's max(mixed $value, mixed ...$values) too
```

**A method that waits for I/O is written `async`,** as `public async User profile(string id)`, and a call of it is an `Async<T>` that runs when it is awaited (section 34).

### One method per name

Give each method its own name, since a class has no two methods of one name.

<!-- example guide-one-name -->
```csharp
public class Grants
{
    public string grantUser(string id) => `user ${id}`;

    public string grantPage(string path) => `page ${path}`;
}
```

**A class has one method per name, so there is no overloading by argument types.** A second method with the same name is a compile error, whatever it takes. Give each method a name that says what it takes, so a reader of the call knows which one runs:

<!-- example one-method-per-name: members -->
```csharp
public void grantUserAccess(User user) { … }          // compiles
public void grantPageAccess(Page page) { … }          // compiles
public void grant(User user) { … }
public void grant(Page page) { … }                    // compile error: grant is declared twice. Name each by what it takes, as in grantPageAccess
```

### Unreachable code and `never`

Write no statement after a `return`, `throw`, `break` or `continue` in the same block. Declare a method that never returns as `never`.

<!-- example guide-reachable -->
```csharp
public class Totals
{
    public int of(List<int> prices)
    {
        int sum = 0;
        for (const price of prices) {
            if (price < 0) {
                continue;
            }
            sum += price;
        }

        return sum;
    }
}
```

**A statement that can never run is a compile error.** A statement after `return`, `throw`, `break`, `continue` or a call that never returns in the same block never runs, and neither does one after an `if` whose every branch ends the block, or after a loop that never ends, such as a `do` whose body ends the block. A loop's condition alone never ends it only when it is the constant `true`, as in `while (true)` and `for (let i = 0; true; i++)`, judged from what it says and not from what a pass narrows it to, so a `do … while (again)` on a `bool` local ends once `again` is false. The error names the line that ends the block, and says to delete the statement or move it above that line. The block of an `if` or a `for … of` whose condition never finishes, as `if (throw new ArgumentException("empty"))`, never runs either, and the error says to write the condition as its own statement in place of the `if` or the `for`.

<!-- example unreachable-statements: members -->
```csharp
public int total(List<int> prices)
{
    int sum = 0;
    for (const price of prices) {
        if (price < 0) {
            continue;
            sum -= price;                     // compile error: continue ends the block, so this never runs
        }
        sum += price;
    }
    return sum;
    sum = 0;                                  // compile error: return ends the block, so this never runs
}

public int passes(bool again)
{
    int count = 0;
    do {
        count = count + 1;
    } while (again);
    return count;                             // compiles: the loop ends once again is false
}

public int firstStep()
{
    for (let step = 0; true; step++) {
        return step;
    }
}                                             // compiles: the loop never ends on its condition, so no return follows it
```

**A method that never returns declares the return type `never`.** Every path through its body ends in a `throw` or in a call of another `never` method, and a path that reaches the closing brace is a compile error. A call of one ends the block it is in, as `throw` does, so a statement after it never runs, and `input ?? fail(…)` has the type of `input`. An override of a `never` method returns `never` too. `never` is a whole type: no value has it, so it is also a type argument, as in `Result<int, never>`, the result of work that cannot fail, and the type of a parameter, a property or a local, which then holds no value, as `List<never>` holds no element. An expression body returns its value, so a `never` method with one, as `never stop() => 1;`, is a compile error unless the expression never finishes, as `=> throw new ArgumentException("stopped")` does.

<!-- example never-methods: members -->
```csharp
public static never fail(string reason) => throw new BadPayload(reason);   // compiles

public string name(string? input) => input ?? Example.fail("name");         // compiles: the result is a string

public static Result<int, never> one() => Result.Ok(1);                     // compiles: a result that cannot fail

public static never stop(bool urgent)
{
    if (urgent) {
        throw new BadPayload("stopped");
    }
}                                                                            // compile error: stop is never, and it reaches its closing brace when no throw runs before it
```

### Parameter defaults

Write any expression as a parameter's default. It runs on each call that leaves the argument out.

<!-- example guide-default -->
```csharp
public class Greeter
{
    public string greet(string name = "guest") => `Hello, ${name}`;
}
```

**A parameter's default is any expression,** and it runs each time a call leaves the argument out, from PHP# and from plain PHP alike, so `new` gives each call its own object. It runs before the method, so a default that reads `this` or another parameter is a compile error. A call has the effects of each default it leaves out, as if it wrote the default itself, and a call through a class runs the default of the override it reaches (section 29).

<!-- example parameter-defaults -->
```csharp
public class Tickets
{
    private static int issued = 0;

    public static int next()
    {
        Tickets.issued += 1;
        return Tickets.issued;
    }

    public static int take(int number = Tickets.next()) => number;   // compiles: next() runs each time a call leaves number out

    public static int after(int start, int end = start + 1) => end;  // compile error: a default runs before the method, so start is not there yet
}
```
<!-- run parameter-defaults
Tickets.take();     // 1
Tickets.take(10);   // 10
Tickets.take();     // 2
-->

### `when` conditions

Write `when` after the parameters to state what a method takes, and test that condition before each call.

<!-- example guide-when -->
```csharp
public class Seats
{
    public string book(int guests) when guests >= 1 => "booked";

    public string any(int guests)
    {
        if (guests < 1) {
            return "no seats";
        }

        return this.book(guests);
    }
}
```

**A method or a constructor states what it takes with `when`,** after its parameters. `when` takes any `bool` test with no effect over the parameters, `this` and constants, and a test that calls what has an effect, or names a member a caller can't reach, is a compile error. The test is checked as the body's first statement, for every caller, plain PHP included, and throws `ArgumentException` naming the condition and the values, as `` `Room.book` takes adults <= this.capacity, and got adults = 3. `` `sharp build` also refuses each call that doesn't show it meets the condition, and prints what is still to show.

<!-- example method-conditions -->
```csharp
public class Room
{
    public Room(public int capacity { get; }) { }

    public string book(int adults, int children) when adults >= 1 && children >= 0 && adults + children <= this.capacity => `booked`;

    public static string whole(Room room, int guests)
    {
        if (guests < 1 || guests > room.capacity) {
            return "no room";
        }

        return room.book(guests, 0);                 // compiles: the test before the call shows the condition
    }

    public static string any(Room room, int guests) => room.book(guests, 0);   // compile error: still to show for the call room.book(guests, 0)
}
```

A call shows the condition from what its path knows: a plain number, text or list; each test the path passed, by `if`, `else`, `while`, `?:`, `match`, `&&`, or an early `return` or `throw`, until a local it names is written; the caller's own `when`; and what a value's constructor states with `when`, for a type whose stored properties never change. A test that reads a property that can change holds until the next write, `await` or call that isn't the method itself. The checker does whole-number arithmetic and compares tests, and searches for nothing.

- An interface's, `abstract` or `virtual` method states its `when` for every class that implements or overrides it, and a `when` on the override is a compile error.
- A method with two parents takes what either one takes, and with a parent that states none it takes anything.
- A method with a `when` is called, never passed. Pass a lambda that calls it.
- A value a call gives goes into a local first, which the caller tests and passes.
- A law reads `when` as that `throw` written by hand (section 28), so it proves no more.

**`callable` is only the type of a parameter an `extern` line states** (section 23), as plain PHP's `add_action` takes its callback. It takes any function value: a method value such as `this.saved`, a lambda, or a value of any `Function<…>` type. Plain PHP receives the closure the value already is, and nothing is checked once it crosses. Plain PHP calls a string as the function it names, and PHP# never does, so a string passed there is a compile error. Anywhere else, the type of a local, a property, a return type, a PHP# method's parameter or a type argument, `callable` is a compile error, because a PHP# function value has the `Function<…>` type that says what it takes and gives (section 14). A call that leaves out a parameter the line gives a default passes the line's default to plain PHP:

<!-- example extern-callable -->
```php
namespace Vendor\Hooks;

function add_action(string $hook_name, callable $callback, int $priority = 10, int $accepted_args = 1): bool { return true; }
```

<!-- example extern-callable -->
```csharp
// app/Stubs/Hooks.sharp
namespace App.Stubs;

import Vendor.Hooks;

extern bool Hooks.add_action(string hookName, callable callback, int priority = 10, int acceptedArgs = 1) uses none;
```

<!-- example extern-callable -->
```csharp
// app/Posts/Saving.sharp
namespace App.Posts;

import Vendor.Hooks;

public class Saving
{
    public void register()
    {
        Hooks.add_action("save_post", this.saved, 10, 3);   // compiles: plain PHP receives this.saved as a closure
        Hooks.add_action("deleted_post", this.deleted);     // compiles: plain PHP receives priority 10 and acceptedArgs 1
        Hooks.add_action("init", "my_function");            // compile error: a string is never a function value
        callable later = this.saved;                         // compile error: callable is only the type of an extern line's parameter
    }

    public void saved(int id, string title, bool update) { }

    public void deleted(int id) { }
}
```

### Code stands once

**Code stands once in a project.** A rule that stands once is changed once, so the build refuses a copy and names the other place.

- **A method with another method's code is a compile error:** "`ModelSchema.columnName` has the same code as `Query.columnOf`." Two methods are the same when their parameter types, return type, `async` and effects are equal, and so is their code once formatting, comments and the names of parameters and locals are set aside. Code written two ways is one code: a body of one `return` or one expression is the expression body of it, `b == a` is `a == b`, as for `!=`, `&&` and `||`, `b > a` is `a < b`, and the sides of a `+` or a `*` of a number swap freely. Two sides keep their order when one of them calls, creates, assigns, throws or awaits, and those of a `+` or a `*` when neither shows it is a number by what it writes, since `+` also joins strings. Every other name is the declaration it resolves to, so the same text over two imports is not the same, two classes that each read their own members are not, and two classes' constructors are not.
- **A block of another method is a compile error:** "these 12 lines of `Refunds.export` also stand in `Orders.export`." A block is 100 tokens in a row over at least 10 lines, compared as a method's code is. The longest run two places share is one error, and two equal methods are one error.
- **These are not copies:** an override, a whole method that implements an interface, a whole method of fewer than 20 tokens, a test, an installed package's code, and a migration, which is a class that extends `Migration`: one that ran on a database is never edited.

## 8. Functions

Write no top-level function, and call no PHP function. Call a method of the value, as `name.trim()`, or a static method of the standard library, as `Math.max(a, b)`.

<!-- example guide-functions -->
```csharp
public class Price
{
    public string label(string name) => name.trim();

    public int larger(int a, int b) => Math.max(a, b);
}
```

There are no top-level functions. Shared code lives in static methods on a class.

**A PHP function is reached through the type it works on,** as a method the standard library declares with an extension (section 26), as in `name.trim()`. Otherwise it goes through a static class of the standard library (section 23), as in `Math.max(a, b)` and `Json.encode(body)`.

<!-- example standard-library-calls -->
```csharp
import Sharp.Encoding.Json;

public class Receipt
{
    public string label(string name) => name.trim();                        // compiles
    public int larger(int a, int b) => Math.max(a, b);                      // compiles
    public string body(Map<string, int> payload) => Json.encode(payload);   // compiles
    public string raw(string name) => trim(name);                           // compile error: no function trim exists
}
```

- **PHP is reached only through the standard library.** A bare call names a local or nothing, so calling a built-in function by its bare name from `.sharp` code is the compile error a misspelled name gets. The fourteen effect classes of section 29 replace the functions for their effects, so `printf`, `time()` and `file_put_contents` are compile errors too.
- **A built-in the standard library has no member for is declared with `[Import]`,** a static method without a body whose PHP# types check each argument and the result (section 23).
- **PHP's constants are reached the same way,** as `Int.MAX` gives the largest `int`. A bare `CURLOPT_TIMEOUT` is a compile error, because a bare uppercase name is always the code's own constant.

**Output and exit go through the standard library.** `echo` and `print` are removed, and output goes through `Console` (section 29). `die` is removed, because `die("…")` prints its message and exits with status 0, which reports success. Exiting goes through `Process`.

<!-- example output-and-exit: statements -->
```csharp
import Sharp.IO.Console;
import Sharp.System.ExitCode;
import Sharp.System.Process;

public class Prune
{
    public Prune(private Console console, private Process process) { }

    public void run(int pruned, bool failed)
    {
        if (failed) {
            this.console.writeError("Prune failed");         // compiles: the message goes to standard error
            this.process.exit(ExitCode.failure);             // compiles: ends the process with status 1
            this.process.exit(2);                            // compile error: Process.exit takes an ExitCode, as new ExitCode(2)
        }
        this.console.writeLine(`Pruned ${pruned} carts`);    // compiles
    }
}

echo "Pruned";                                               // parse error
print "Pruned";                                              // parse error
printf("Pruned");                                            // compile error: no function printf exists
public void stop() { exit(1); }                              // compile error: no function exit exists
public void fail() { die("Prune failed"); }                  // compile error: no function die exists
```

- `Process.exit(code)` takes an `ExitCode`, the status a program ends with, from 0 to 255 (section 27).
- Exiting skips every `finally` block, as PHP's `exit` does.
- Printing has the effect `Console`, and exiting has the effect `Process` (section 29).

## 9. Constructors

Name a constructor after its class, and write an access modifier on a parameter that declares a member.

A constructor is named after its class. A parameter with an access modifier declares a member, and the parameter spells out which kind:

- **`private Planner planner`** declares a field.
- **`public Account account { get; }`** declares a property. A `public` parameter without accessor braces is a compile error, just as a public field is.
- **A parameter with no modifier** is an ordinary parameter.

<!-- example parameter-members: members in StoreService -->
```csharp
public StoreService(
    private Planner planner,
    [Field(label: "Account")] public Account account { get; private set; },
) {
    if (!account.active) { throw new InactiveAccount(account); }
}

public Planner plans() => this.planner;
```

**A member declared on a parameter is a property like one declared in the class body:** its access levels, accessors, accessor bodies, observers, behaviors and attributes, and a default after its accessors and behaviors, which the call may leave out. A default before the accessors, as PHP orders a promoted property, is a compile error that says to write it after them. The argument is a write while the constructor runs, so a `set` body and the behaviors run on it, and on the default too, while the observers wait until the object is built, as section 6.2 says. A parameter without a default is required by every call, so `required` on one is a compile error. A computed property and `lazy` compute their own value, and a parameter receives one, and `static` belongs to no one object, so each goes on a member in the class body:

<!-- example parameter-member-limits: members in Ledger -->
```csharp
public Ledger(
    public string name { get; set => field = value.trim(); } = "",   // compiles: the argument runs through set
    public string slug => this.name.trim(),                          // compile error: a parameter cannot be a computed property
) { }
```

<!-- example optional-parameter-properties -->
```csharp
public class GatewayEvent
{
    public GatewayEvent(
        public string type { get; },                // compiles: a required property
        public string rawBody { get; } = "",        // compiles: an optional property, "" when the call leaves it out
    ) { }
}
```
<!-- run optional-parameter-properties
GatewayEvent paid = new GatewayEvent("charge.succeeded");
paid.rawBody;   // ""
-->

**A constructor marked `required`** is one that `new Self(…)` can call on the class and on every subclass. Section 25 gives its rules.

**A PHP# object is only built through its constructor,** so every object holds what its constructor checks. `new` and `createInstance` (section 25) run it, and so do plain PHP's `new`, `ReflectionClass::newInstance` and `newInstanceArgs`, and a lazy proxy's factory. `unserialize` builds a struct or a class through its `parse`, which runs the constructor (section 10). Each other way plain PHP creates an object throws an `Error` that names the type, "App.Account is built only through its constructor, which this creation doesn't run": `ReflectionClass::newInstanceWithoutConstructor`, `newLazyGhost` and `resetAsLazyGhost`, PDO's `FETCH_CLASS` and every driver's fetch into a class, and SOAP's class map. A plain PHP class that extends a PHP# class is built the same way, through a constructor chain that runs the PHP# constructor, so a test double that skips it, as PHPUnit's `createMock` makes, throws "App.Catalog is built only through its constructor, which this creation doesn't run".

### 9.1 Named constructors

Give a second constructor a name, pass on to the main one with `: this(…)`, and create with `new`.

A class has one unnamed main constructor. Any other constructor has a name and passes control to the main one with `: this(…)`. Every creation is written `new Class…`.

<!-- example named-constructors: statements in Artifact
string json = "{}";
-->
```csharp
public Artifact(public Manifest manifest { get; }) { }
public Artifact.fromJson(string json) : this(Manifest.read(json)) { }

let artifact = new Artifact.fromJson(json);
```

- The dependency container always uses the main constructor (section 32).
- A class has one main constructor, as it has one method per name (section 7).
- A static method that looks up an existing object, such as `Journey.forUuid`, stays a static method.
- A named constructor marked `required`, as in `public required Artifact.fromJson(string json)`, is one every subclass declares, so `new TItem.fromJson(…)` and `new Self.fromJson(…)` can call it (sections 11 and 25).
- An abstract class has no objects of its own, so a named constructor it declares is `required`, the one each subclass declares.

**A subclass's constructor always calls its parent's with `: super(…)`,** as in `public Order(Row row) : super(row) { }`, even when the parent's takes no arguments. A constructor without the call is a compile error:

<!-- example super-call -->
```csharp
// app/Document.sharp
namespace App;

public class Document
{
    public Document() { }
}
```

<!-- example super-call -->
```csharp
// app/Invoice.sharp
namespace App;

public class Invoice : Document
{
    public Invoice(public int number { get; }) : super() { }      // compiles: Document takes no arguments, and the call is still written
}
```

<!-- example super-call -->
```csharp
// app/CreditNote.sharp
namespace App;

public class CreditNote : Document
{
    public CreditNote(public int number { get; }) { }             // compile error: CreditNote extends Document, so write : super()
}
```

**`this` is refused in the arguments of `: super(…)` and `: this(…)`,** because the object doesn't exist until the constructor runs:

<!-- example constructor-call-this: members in Artifact -->
```csharp
public Artifact(public Manifest manifest { get; }) { }
public Artifact.fromJson(string json) : this(Manifest.read(json)) { }   // compiles
public Artifact.copy() : this(this.manifest) { }                        // compile error: `this` is not available before the constructor runs: pass a parameter instead.
```

**A get-only property is set once.** A named constructor runs on the new object after the main constructor, so it can't set a get-only property again. A property that a named constructor sets again is declared `{ get; init; }` (section 6.1):

<!-- example set-once: members in Money -->
```csharp
public Money(public int amount { get; }, public string currency { get; init; }) { }
public Money.zero(string currency) : this(0, "USD") { this.currency = currency; }   // compiles: currency is init
public Money.free(string currency) : this(1, currency) { this.amount = 0; }         // compile error: amount is get-only, and the main constructor set it
```

## 10. Structs

Write a `struct` for data that is compared and copied by value, and change it with `with`.

A `struct` is a value type.

- **A struct never changes.** A method returns a changed copy, usually built with `with`. `point.x = 5` is a compile error that names a method returning a changed copy.
- **A struct has no effects** (section 29). Its methods, `get` bodies and operators reach no database, network, file, clock or event, as a value is the same wherever it is read, so `public int inEuros(Http http) => http.get(url).status;` is a compile error: "`Money.inEuros` has the effect `Http`, and a struct has no effects." A class that takes the value does the work.
- **`readonly struct` is a compile error,** because every struct is already read-only.
- **A struct takes every visibility a class takes,** `public` and `internal` (section 5), and is `internal` when it names neither. An `internal struct` reaches its namespace and every namespace below it, so a module keeps a value type of its own private. Any other modifier, as `abstract` or `final`, is a compile error.
- **`==` compares values.** `===` works on classes only (section 19).
- **A struct cannot inherit or be inherited,** but it can implement interfaces.
- **A struct has no default value.** Every property or field without an initial value must be set when the struct is created, and `= null` makes a nullable one optional.
- **A struct can be generic,** as in `public struct Pair<TFirst, TSecond>`, with the type parameters of section 11.

<!-- example struct-changes -->
```csharp
// app/Point.sharp
namespace App;

public struct Point
{
    public int x { get; init; }
    public int y { get; init; }
    public Point moved(int dx, int dy) => this with { x: this.x + dx, y: this.y + dy };
}
```

<!-- example struct-changes -->
```csharp
// app/Size.sharp
namespace App;

public readonly struct Size { … }     // compile error: every struct is already read-only; write struct
```

<!-- example struct-changes: statements
Point p = new Point { x: 1, y: 2 };
-->
```csharp
Point q = p.moved(1, 0);              // compiles: q is a changed copy, and p is unchanged
p.x = 5;                              // compile error: a struct never changes; return a changed copy from a method, such as moved
Point origin = new Point { x: 0 };    // compile error: y has no initial value, so set it when the Point is created
```

<!-- example internal-struct -->
```csharp
// app/Shop/CheckoutTotals.sharp
namespace App.Shop;

internal struct CheckoutTotals
{
    public CheckoutTotals(public int subtotal { get; }, public int shipping { get; }) { }
}
```

<!-- example internal-struct -->
```csharp
// app/Shop/Checkout.sharp
namespace App.Shop;

public class Checkout
{
    public int total(int subtotal)
    {
        const totals = new CheckoutTotals(subtotal, 499);   // compiles: CheckoutTotals is internal to App.Shop, and this is App.Shop

        return totals.subtotal + totals.shipping;
    }
}
```

<!-- example internal-struct -->
```csharp
// app/Reports/Revenue.sharp
namespace App.Reports;

import App.Shop.CheckoutTotals;                             // compile error: CheckoutTotals is internal to App.Shop, and App.Reports is outside it

public class Revenue { }
```
<!-- run internal-struct
import App.Shop.Checkout;
new Checkout().total(2500);   // 2999
-->

### `with` and backed structs

Write `value with { name: other }` to get a changed copy.

`with` copies an object or a struct and sets the listed properties through their `init` or `set` accessors. The original is unchanged.

**A struct backed by a built-in type, `struct Name : T`, is stored as its `value`, a `T`, where `T` is `string`, `int`, `float` or `bool`.** The backing type comes first in the header, before any interface, as an enum's does: `public struct Decimal : string, Comparable<Decimal>`. A capitalized type after the colon is an interface, and a struct or any other type in the backing type's place is a compile error that names the four.

- A backed struct with no fields holds its value. Its constructor takes the one `T value` and may check it, and a struct that declares none gets one. Its `parse(T value)` runs that constructor.
- A backed struct with fields computes its value, as `public string value => this.iso();`, and declares its own `public static Name parse(T value)`. The compiler names `value` or `parse` when either is missing.
- `Json.encode`, `serialize` and the `parse` of a containing type store and read it as its value, so `Json.encode(new Signup(new Email("a@b.c")))` writes `{"email":"a@b.c"}`, and reading `"not-an-email"` throws from `Email`'s constructor.
- `==`, the hash and `Map` keys come from the value alone, so two values with one `value` are one key, whatever fields they hold beside it.
- `toString()` is display only. A class with `parse(string)` and `toString()` and no backing type stores nothing, so a struct field of it is a compile error that says to declare `: string`.

<!-- example backed-struct -->
```csharp
// app/Email.sharp
namespace App;

public struct Email : string
{
    public Email(string value)
    {
        if (!value.contains("@")) {
            throw new ArgumentException("no email address");
        }
    }
}
```

<!-- example backed-struct -->
```csharp
// app/UserId.sharp
namespace App;

public struct UserId : int { }    // compiles: its constructor takes the int value, and UserId.parse(7).unwrap() runs it
```

### `parse` of a struct

Call a struct's `parse` to read it from data you do not trust. It gives a `Result`.

**A struct keys a `Map` when every field has `==`, by its whole value with nothing declared, or when it declares `==` with `hash()`, by that pair.** It is the general rule for keys (section 12): a struct whose every field has `==` has `==` and `hash()`, and a struct with a field that has none, such as a function, declares both (section 19). Two structs are one key when they are `==`. A struct gets JSON key text only from its value, when it is backed by `int` or `string`, so `Json.encode` of a `Map` keyed by any other struct is a compile error, because a JSON object key is text.

**Every struct has a static `parse`,** which takes a `Map<string, Any?>|Object`, reads the `Map`'s keys or the object's public properties and gives a `Result<RenewRequest, ParseError>` (section 31): the struct, or one `ParseError` that lists every bad field. A bad field is an expected failure, so `parse` returns it as a value. The name follows `Int.parse` (section 24). Every class gets one the same way, and `methods()` (section 25) gives it with that parameter type. A type that declares its own `parse` declares `static Result<Self, ParseError> parse(Any? value)`, and any other static `parse` it declares is a compile error, so a method of another job takes another name. A `parse`, generated or declared, builds an object, so it has no effects, as a constructor has none (section 29).

<!-- example struct-parse: statements
Map<string, Any?> payload = ["customerId": "abc"];
-->
```csharp
public struct RenewRequest
{
    public RenewRequest(
        public int customerId { get; },
        [Key("plan_code")] public Plan plan { get; },
        public string? coupon { get; },
    ) { }
}

RenewRequest request = RenewRequest.parse(payload).unwrap();   // throws: "customerId: expected int, got string 'abc'; plan_code: missing"
RenewRequest? maybe = RenewRequest.parse(payload).ok();        // null on any bad field
```

- The keys are the parameter names of the main constructor (section 9.1), then every other stored property, whatever its setter's visibility, so a `private set` property and a machine's (section 20.2) are read and written too. A computed property stores nothing.
- `[Key("plan_code")]` renames the key a parameter reads.
- A nested struct parses the same way.
- A `List` checks each element.
- An enum parses from its value, and a value that no case has is a problem that lists the values: "level: expected h1 or h2, got string 'H7'".
- A missing key for a `T?` parameter reads as null.
- A backed struct, as `Decimal` and `Instant` (section 24), reads through its own `parse` of its value, so `"1.50"` is a `Decimal`. Its error message is the field's problem.
- A field of a union, of classes as `Voucher|Coupon` or of scalars as `(string|int|float|bool)?`, reads as the first member, in the order the field writes them, that reads the value with no problem. A scalar member reads JSON's value as it is and a query's from its text, so `int|string` reads `"3"` from JSON as `"3"` and from a query as `3`.

An object's public properties parse the same way as a `Map`'s keys, so a row object from plain PHP becomes a checked struct:

<!-- example struct-parse-object: statements
Object row = Rows.withId("abc");
-->
```csharp
public struct OrderRow
{
    public OrderRow(public int id { get; }, public string number { get; }) { }
}

OrderRow order = OrderRow.parse(row).unwrap();   // row is a plain PHP object from a database query; throws: "id: expected int, got string 'abc'"

public class OrderRecord
{
    public OrderRecord(public int id { get; }, public string number { get; }) { }
}

OrderRecord record = OrderRecord.parse(row).unwrap();   // a class parses the same way, by its main constructor's parameters, then every other stored property; throws: "id: expected int, got string 'abc'"
```

### Encoding structs and classes

Write `Json.encode(value)` to write a struct or a class. It writes the fields that the type's `parse` reads.

<!-- example guide-encode -->
```csharp
import Sharp.Encoding.Json;

public struct ParcelLabel
{
    public ParcelLabel(public string sku { get; }, public int count { get; }) {}
}

public class Labels
{
    public string written(ParcelLabel line) => Json.encode(line);
}
```

**`Json.encode` writes a struct or a class by the fields its `parse` reads,** so one declaration governs reading and writing. Each field is written under its key, a backed struct as its value, and a field marked `[Key(omitNull: true)]` is left out when it is null. A missing key of such a field reads as null. A main constructor parameter that holds no property can't be written, so `Json.encode` of a type whose `parse` reads one is a compile error that names the parameter: "`Json.encode` writes `Price` from the properties its `parse` reads, and the main constructor parameter `cents` holds no property."

**`serialize` writes a struct or a class as its stored form, the fields `Json.encode` writes, and `unserialize` builds it again through its `parse`,** so the constructor runs on every copy, as a queued job or a cached value is read back. A copy reads back `==` to the original, and data its type no longer reads, as a cached value written before its type changed, throws a `ArgumentException` that lists every bad field, or the constructor's own error. `serialize` of a type with no stored form throws an `Error` that names the class and says why: a main constructor parameter that holds no property, as a service a class takes, a field that holds a function, or a `Map` keyed by a type that has no text. A class whose plain PHP parent serializes its objects itself, through `__serialize` and `__unserialize`, as an ORM's model does, keeps the parent's. PHP# code declares none of `__serialize`, `__unserialize`, `__sleep` and `__wakeup`.

**`typeof(T).encode(value)` gives the stored form as a value, the inverse of `typeof(T).parse(value)` (section 25),** each JSON object `Json.encode` would write a `Map` and each JSON array a `List`, with every field `parse` reads at any visibility, so a storage layer in another namespace keeps a class's `internal` fields, and `typeof(T).parse(typeof(T).encode(x)).unwrap() == x`.

### Families of types

Mark a sealed interface, an abstract class or a data enum `[Tag("type")]` to read and write its variants by a tag.

**A family is a sealed interface, an abstract class or an enum whose cases carry data, marked `[Tag("type")]`.** Each variant below it, a class, a struct or an enum case, names itself with `[Key("card")]`. The family's `parse` reads the variant whose name the input holds under the tag's key, and `Json.encode` writes a variant with its name under that key, so renaming a class never changes stored data. An interface holds no static method body, so an interface family's `parse` is called from PHP# code. `typeof(Self).withTag(name)` gives the variant's class (section 25).

<!-- example data-in-out -->
```csharp
// app/Payments/PaymentMethod.sharp
namespace App.Payments;

import Sharp.Tag;

[Tag("type")]
public sealed interface PaymentMethod { }
```

<!-- example data-in-out -->
```csharp
// app/Payments/Card.sharp
namespace App.Payments;

import Sharp.Key;

[Key("card")]
public struct Card : PaymentMethod
{
    public Card(public string last4 { get; }) { }
}
```

<!-- example data-in-out -->
```csharp
// app/Payments/Payment.sharp
namespace App.Payments;

import Sharp.Decimal;
import Sharp.Key;

public struct Payment
{
    public Payment(
        [Key("return_url")] public string returnUrl { get; },
        public Decimal amount { get; },
        [Key(omitNull: true)] public string? coupon { get; },
        public PaymentMethod method { get; },
    ) { }
}
```
<!-- run data-in-out
import App.Payments.Card;
import App.Payments.Payment;
import Sharp.Decimal;
import Sharp.Encoding.Json;
Json.encode(new Payment("https://shop.test/done", Decimal.parse("1.50").unwrap(), null, new Card("4242")));   // "{\"return_url\":\"https://shop.test/done\",\"amount\":\"1.50\",\"method\":{\"type\":\"card\",\"last4\":\"4242\"}}"
-->

- A variant without `[Key]` is a compile error: "`Cash` is a variant of `PaymentMethod` and gives no name for it." A backed machine's case is named by its value instead (section 20.2).
- Two variants of one family with one name are a compile error: "`Debit` and `Card` are both named `card` in `PaymentMethod`."
- A field of a variant read by the tag's key is a compile error: "`type` is read twice: by the tag of `PaymentMethod` and the main constructor parameter `type`."
- A name the family has no variant of is the problem of the tag's key: "type: expected bank or card, got string 'cash'". The names are listed in their order.

## 11. Generics

Name a generic class's type argument wherever you name the class, as `Counter<Order>.count`.

<!-- example guide-generics -->
```csharp
public class Tally<TItem>
{
    public static int count { get; set; } = 0;
}

public class Reader
{
    public int strings() => Tally<string>.count;
}
```

**Generics are reified.** The running program knows every type argument.

- `page is PaginatedList<Order>` is checked while the code runs.
- A value of the wrong type throws a `TypeError` where it enters PHP# from plain PHP. Section 12 lists where a value enters. An `int` where PHP# expects a `float` does not throw: it becomes a `float` (section 24).

**Each type argument of a generic class has its own static members.** `Counter<Order>.count` is separate from `Counter<User>.count`, and a static member may use the class's type parameters:

<!-- example generic-statics: statements -->
```csharp
public class Counter<T>
{
    public static int count { get; set; } = 0;
    public static List<T> seen { get; set; } = [];      // compiles: a static member may use T
}

Counter<Order>.count += 1;
Counter<User>.count;                                     // 0: Counter<User> has its own count
Counter.count;                                           // compile error: name the type argument, as in Counter<Order>.count
```

A static field names its type arguments: `Counter<Order>.count`. A bare `Counter.count` names none and is a compile error. A static method call fixes them as a generic method call does, below.

### Writing type arguments

Name a generic type's arguments, as `List<int>`, where you declare it. A generic method call takes them from its arguments.

<!-- example guide-type-arguments -->
```csharp
public class Shelf
{
    public int count()
    {
        const List<int> sizes = [3, 5];

        return sizes.count();
    }
}
```

**Writing type arguments:**

- **`new` names them, or takes them as a generic method call does,** from its arguments or from the declared type its object goes into: `new PaginatedList<Order>(…)`, `PaginatedList<Order> page = new PaginatedList(rows)` and `new Box(5)`, a `Box<int>`, all compile, and a `new` that nothing fixes a type argument of is a compile error that says to write them. A class value that carries them gives them too, as in `new (pages)()` (section 25). `new Self(…)` names none, because `Self` is the class with its own type parameters.
- **A type names them too:** `PaginatedList<Order> page`. `Class<PaginatedList>` is the one exception: a class type names the class itself.
- **A generic method call fixes them** from the arguments it receives, or from the declared type its result goes into. The declared type reaches the call through each arm of a `match`, through the result of a lambda written for a function type, and through the parameter of an outer generic call that the declared type fixed. An argument fixes a type PHP# writes: `int` for `5`, `List<int>` for `[1, 2]` and the enum for its case, never the literal's own type. A type argument that none of these fixes is a compile error.
- **A static method call of a generic class fixes the class's type arguments the same way,** or names them on the class: `Holder<int> holder = Holder.of(5);`, `const holder = Holder.of(5);` and `Holder<int>.of(5)` all compile, and a bare `Holder.empty()` with no declared type, which nothing fixes, is a compile error.
- **A plain PHP generic class,** declared with PHPDoc's `@template`, names its type arguments in a PHP# type, as in `Collection<Order>`, and `new` names them or takes them as it does for a PHP# class. A bare `Collection items`, or a `new Collection()` that nothing fixes them for, is a compile error that names the type parameters to write. A type parameter with a default may be left out. The checker checks the type arguments, but the object carries none while the code runs, since PHPDoc's types never reach the engine. So a type test tests the class alone: `x is Collection` compiles, and `x is Collection<Order>` is a compile error that says the type argument is unknown while the code runs (section 21).

<!-- example plain-php-generic-types: members -->
```csharp
public void fill(Cell<float> cell) { }                  // compiles: the type names Cell's type argument
public void clear(Cell cell) { }                        // compile error: Cell needs its type argument, as in Cell<float>
internal bool holds(Any value) => value is Cell;        // compiles: a type test tests a plain PHP class alone
```

<!-- example generic-method-inference: statements alone
namespace App.Inference;
import App.Order;
Cache cache = new Cache();
-->
```csharp
public class Cache
{
    public T get<T>(string key) { … }
    public T keep<T>(T value) => value;
}

List<Order> orders = cache.get("orders");               // compiles: the declared type fixes T as List<Order>
List<Order> kept = cache.keep(cache.get("orders"));     // compiles: keep's parameter takes List<Order>, which fixes get's T
const orders = cache.get("orders");                     // compile error: nothing fixes T; write cache.get<List<Order>>("orders")
```

<!-- example new-inference: statements alone
namespace App.Inference;
-->
```csharp
public class Box<T>
{
    public Box(public T value { get; }) { }
}

public class Shelf<T>
{
}

const box = new Box(5);                                 // compiles: the argument fixes T as int
Shelf<string> shelf = new Shelf();                      // compiles: the declared type fixes T as string
const empty = new Shelf();                              // compile error: nothing fixes T; write new Shelf<string>()
```

### Type arguments at run time

Write type arguments wherever PHP# creates a generic object, since the running program tests them.

**A generic object that plain PHP creates without type arguments** (`new PaginatedList($rows)`, or Laravel's container) has its bounds as its type arguments, checked where it enters PHP# instead of trusted. Under `PaginatedList<TItem : DatabaseEntity>`, a raw page is a `PaginatedList<DatabaseEntity>`. A parameter that needs `PaginatedList<Order>` throws `TypeError`. A method that takes any page is generic. PHP# code never creates a raw object, because a type argument it can't fix or infer is a compile error.

<!-- example raw-generic-objects: statements
use App\PaginatedList;
$rows = [new App\Order()];
$report = new App\Report();
-->
```php
$page = new PaginatedList($rows);                       // plain PHP: no type arguments, so the page is a PaginatedList<DatabaseEntity>
$report->show($page);                                   // throws TypeError: show needs a PaginatedList<Order>
$report->count($page);                                  // accepted: TItem is fixed as DatabaseEntity
```

<!-- example raw-generic-objects -->
```csharp
public class Report
{
    public void show(PaginatedList<Order> page) { … }
    public int count<TItem : DatabaseEntity>(PaginatedList<TItem> page) { … }
}
```

**Every type argument is carried at runtime, written or inferred,** so a generic method can use a type parameter that its call inferred:

<!-- example inferred-type-arguments: statements
Inbox inbox = new Inbox();
List<Order> orders = [new Order()];
Any message = new Order();
-->
```csharp
public class Inbox
{
    internal bool holds<TItem>(List<TItem> items, Any value) => value is TItem;
}

inbox.holds(orders, message);   // compiles: TItem is inferred as Order, and value is TItem tests Order when the code runs
```

A collection's elements are still checked where it enters from plain PHP (section 12).

**`serialize` keeps a collection,** so a queued job or a cached value may hold one. `unserialize` gives a `Map` back as a `Map` and a `Set` as a `Set`, with the same entries in the same order, alone or inside a `List`, a struct or a class, in the same process or a fresh one, and whatever classes it allows, as it gives back an array. A collection's type arguments are the types of its elements, so the copy is a `Map<string, int>` exactly when the original is, and a field whose read-back collection holds a wrong entry throws a `ArgumentException` that lists the problems its struct's or class's `parse` gives (section 10).

### Declaring type parameters

Name a type parameter with a capital `T`, as `TItem`, and write its bound after `:`. A type argument must be within the bound.

<!-- example guide-bounds -->
```csharp
public interface Priced
{
    int cents { get; }
}

public class Basket<TItem : Priced>
{
    public int total(List<TItem> items)
    {
        int sum = 0;
        for (const item of items) {
            sum += item.cents;
        }

        return sum;
    }
}
```

**Declaring type parameters:**

- **Names start with `T`:** `TItem`, `TKey`. Another capitalized name is a compile error, as a name out of its case is (section 24).
- **The bound is written inline:** `<TItem : DatabaseEntity>`.
- **Several bounds use `&`:** `<TItem : DatabaseEntity & Shareable>`.
- **`Object` bounds a type parameter to any object,** `<TValue : Object>`. It joins other bounds with `&`, as in `<TValue : Object & Shareable>`.
- **A bound may name another type parameter,** `<TPart : TItem>`. A `TPart` then goes wherever a `TItem` goes. It is a bound alone, and a bound that leads back to its own type parameter, such as `<TItem : TItem>`, is a compile error.
- **A type parameter with no bound may hold `null`,** so it is bounded by `Any?`.
- **A generic class may be PHP's `Serializable`** through a plain PHP library's interface or parent class. The engine keeps its type arguments ahead of the text its `serialize` writes, and `unserialize` gets that text alone, so the copy is a `PaginatedList<Order>` exactly when the original is.
- **A class value keys a `Map` and joins a `Set`,** through the `==` and the hash of its whole type (section 12), so it satisfies `Equatable` too. `Class<PaginatedList<Order>>` and `Class<PaginatedList<Invoice>>` are two keys, though both run as the plain class name.

<!-- example type-parameter-bounds: members -->
```csharp
public class PaginatedList<TItem : DatabaseEntity> { … }
public PaginatedList<TItem> list<TItem : DatabaseEntity>(Query<TItem> query) { … }
public TValue keep<TValue : Object>(TValue value) => value;
public TValue shared<TValue : Object & Shareable>(TValue value) => value;                       // compiles: Object joins Shareable
public TItem either<TItem : DatabaseEntity, TPart : TItem>(TItem whole, TPart part) => part;   // compiles: a TPart goes where a TItem goes
public void joined<TItem, TPart : TItem & Shareable>() { }                                      // compile error: a type parameter is a bound alone
public void looped<TItem : TItem>() { }                                                         // compile error: the bound of TItem leads back to TItem
```

**`Equatable` bounds a type parameter to the types that have `==`** (section 19). Every such type satisfies it with no declaration: a number, a string, `bool`, an enum whose cases' fields all have `==`, a collection whose elements have `==`, a struct whose fields have `==`, and a class that declares or inherits `operator ==`. A class value does too. A function, `Object`, `Any` and a class without `operator ==` don't. A type parameter has `==` only through its bound, so `==`, `!=`, `contains`, `indexOf` and `remove` on a `List`, a `Map` key, a `Set` element and a value pattern each need `Equatable` or a class or interface bound that declares or inherits `operator ==`. `Equatable` is a bound and never a value's type, so `List<Equatable>` is a compile error. It joins other bounds with `&`, as in `<TItem : Shareable & Equatable>`, and adds no type the running code checks.

<!-- example equatable-bound: statements in Generic
public struct Point { public Point(public int x { get; }) { } }
Point point = new Point(1);
Point samePoint = new Point(1);
Cart cartA = new Cart();
Cart cartB = new Cart();
-->
```csharp
public static bool same<T : Equatable>(T a, T b) => a == b;              // compiles
public static bool sameUnbounded<T>(T a, T b) => a == b;                 // compile error: T has no ==; bound it with Equatable, as in <T : Equatable>
public static bool sameEntity<T : DatabaseEntity>(T a, T b) => a == b;   // compiles: DatabaseEntity declares operator ==
Generic.same(point, samePoint);       // compiles; runs: true, structs compare by value
Generic.same(cartA, cartB);           // compile error: Cart is outside T's bound Equatable, since Cart declares no ==
```

**A class that implements or extends a generic type takes its type argument's type:** `OrderHandler : Handler<Order>` writes `handle(Order item)`. A call from plain PHP still checks `item` against `Order` under the caller's `strict_types`, as every typed parameter is checked, and reflection reports `Order` as its type:

<!-- example generic-implementation -->
```csharp
namespace App.Handlers;

import App.Order;

public interface Handler<T>
{
    void handle(T item);
}

public class OrderHandler : Handler<Order>
{
    public void handle(Order item) { }   // compiles: takes the type argument's type
}
```

<!-- example generic-implementation: statements
$handler = new App\Handlers\OrderHandler();
-->
```php
$handler->handle("x");   // compile error: handle takes an Order
```

### `Self` and named constructors on type parameters

On a value typed by a type parameter, expect a member that returns `Self` to give that type parameter.

**`Self` on a receiver typed by a type parameter is that type parameter** (section 25). In `TBox refill<TBox : Box<int>>(TBox box)`, `box.withValue(5)` returns a `TBox`, not `Box<int>`:

<!-- example self-on-type-parameters: members -->
```csharp
public class Box<T>
{
    public required Box(public T value { get; }) { }
    public Self withValue(T value) => new Self(value);
}

public TBox refill<TBox : Box<int>>(TBox box) => box.withValue(5);   // compiles: withValue returns a TBox
```

**`new TItem.fromJson(…)` calls a named constructor (section 9.1) through a type parameter,** on the type argument the code runs with. The bound marks that named constructor `required`, as it marks the main constructor for `new Self(…)` (section 25). A named constructor is not inherited, so every subclass with objects of its own declares each `required` one above it, which keeps its parameters, and leaving one out is a compile error.

- **`required` passes down.** A bound anywhere below the class that marks it `required` accepts the call, and an abstract class in between declares none of its own.
- **`new Self.fromJson(…)` calls the `required` one of the class the code was called on** (section 25).
- **A plain PHP class declares no named constructor,** so a plain PHP class as the type argument of a type parameter the code calls one through is a compile error that names the class and the constructor.
- **Calling a named constructor that is not `required` through a type parameter** is a compile error that names it:

<!-- example type-parameter-named-constructors -->
```csharp
// app/Records/Record.sharp
namespace App.Records;

public class Record
{
    public static string key { get; } = "id";
    public string id { get; set; } = "";
    public Record() { }
    public required Record.fromJson(Map<string, string> json) : this() { this.id = json[Record.key] ?? ""; }
    public Record.blank() : this() { }
    public static Self read(Map<string, string> json) => new Self.fromJson(json);   // compiles: the fromJson of the class read was called on
}
```

<!-- example type-parameter-named-constructors -->
```csharp
// app/Records/Document.sharp
namespace App.Records;

public abstract class Document : Record   // compiles: an abstract class declares no fromJson of its own
{
    public Document() : super() { }
}
```

<!-- example type-parameter-named-constructors -->
```csharp
// app/Records/Receipt.sharp
namespace App.Records;

public class Receipt : Document
{
    public Receipt() : super() { }
    public Receipt.fromJson(Map<string, string> json) : this() { this.id = "receipt " + (json[Record.key] ?? ""); }
}
```

<!-- example type-parameter-named-constructors -->
```csharp
// app/Records/Documents.sharp
namespace App.Records;

public class Documents<TDocument : Document>
{
    public TDocument load(Map<string, string> json) => new TDocument.fromJson(json);   // compiles: Record requires fromJson above Document
}
```

<!-- example type-parameter-named-constructors -->
```php
// app/Records/PlainRecord.php
namespace App\Records;

class PlainRecord extends Record
{
}
```

<!-- example type-parameter-named-constructors -->
```csharp
// app/Records/Invoice.sharp
namespace App.Records;

public class Invoice : Record
{
    public Invoice() : super() { }
    public Invoice.fromJson(Map<string, string> json) : this() { this.id = "invoice " + (json[Record.key] ?? ""); }   // compiles: keeps the required fromJson
}
```

<!-- example type-parameter-named-constructors -->
```csharp
// app/Records/Repository.sharp
namespace App.Records;

public class Repository<TItem : Record>
{
    public TItem load(Map<string, string> json) => new TItem.fromJson(json);   // compiles: a TItem, created by its type argument's fromJson
    public TItem empty() => new TItem.blank();                                 // compile error: Record.blank is not required, so a subclass may lack it
    public Record plain() => new Repository<PlainRecord>().load([:]);         // compile error: PlainRecord keeps no fromJson of its own
}
```
<!-- run type-parameter-named-constructors
import App.Records.Documents;
import App.Records.Invoice;
import App.Records.Receipt;
import App.Records.Record;
import App.Records.Repository;
new Repository<Invoice>().load(["id": "7"]).id;   // "invoice 7"
new Repository<Record>().load(["id": "8"]).id;    // "8"
new Documents<Receipt>().load(["id": "9"]).id;    // "receipt 9"
Invoice.read(["id": "6"]).id;                     // "invoice 6"
-->

<!-- example required-named-constructors -->
```csharp
// app/Ledger/Entry.sharp
namespace App.Ledger;

public class Entry
{
    public Entry() { }
    public required Entry.fromJson(string json) : this() { }
}
```

<!-- example required-named-constructors -->
```csharp
// app/Ledger/Refund.sharp
namespace App.Ledger;

public class Refund : Entry   // compile error: Refund must declare fromJson, which Entry requires
{
    public Refund() : super() { }
}
```

<!-- example required-named-constructors -->
```csharp
// app/Ledger/Posting.sharp
namespace App.Ledger;

public abstract class Posting
{
    public Posting() { }
    public required Posting.fromJson(string json) : this() { }   // compiles: the fromJson each subclass declares
    public Posting.blank() : this() { }                          // compile error: an abstract class declares only required named constructors
}
```

### Static members of a type argument

Call a static member of a type argument as `TItem.make()`, and declare that member on its bound.

**`TItem.make()` and `TItem.size` reach the static members of the type argument the code runs with.** The bound declares them, and a type argument that redeclares one runs its own:

<!-- example type-parameter-statics -->
```csharp
public class Maker
{
    public static virtual string make() => "maker";
    public static string size { get; } = "maker size";
}

public class Fancy : Maker
{
    public static override string make() => "fancy";
}

public class Builder<TItem : Maker>
{
    public string build() => TItem.make();           // compiles: the make of TItem's type argument
    public string size() => TItem.size;
}
```
<!-- run type-parameter-statics
new Builder<Fancy>().build();   // "fancy"
new Builder<Maker>().build();   // "maker"
new Builder<Fancy>().size();    // "maker size"
-->

**A type parameter bounded by a class takes one class.** Its code reaches the statics of its type argument and creates its objects, and a union of classes, as `Fancy|Plain`, is no one class. So `Builder<Fancy|Plain>` is a compile error at the type argument, which names the type to write, as in "`TItem`'s bound is a class, so its type argument is one class. Write `Builder<Maker>`." A type parameter bounded by an interface, or with no bound, takes a union, as `List<int|string>` does:

<!-- example class-bound-type-arguments: members
public class Maker { public static string make() => "maker"; }
public interface Labeled { }
public class Fancy : Maker, Labeled { }
public class Plain : Maker, Labeled { }
public class Builder<TItem : Maker> { public string build() => TItem.make(); }
public class Tagged<TItem : Labeled> { }
-->
```csharp
public string one() => new Builder<Fancy>().build();               // compiles
public string either() => new Builder<Fancy|Plain>().build();      // compile error: TItem's bound is a class, so its type argument is one class
public Tagged<Fancy|Plain>? labeled() => null;                     // compiles: Labeled is an interface
public List<int|string> values() => [];                            // compiles
```

### 11.1 Variance

Write `out TItem` for a type parameter a type only gives back, and `in TItem` for one it only takes.

<!-- example guide-variance -->
```csharp
public interface Source<out TItem>
{
    TItem next();
}
```

Variance is declared on the type parameter. Classes, interfaces and enums declare it. A case's payload builds the enum's value, so an `out` parameter may appear in it, as in a constructor.

- **`out TItem`:** the type only hands `TItem` out. A `PaginatedList<Order>` can then be used as a `PaginatedList<DatabaseEntity>`.
- **`in TItem`:** the type only takes `TItem` in. A `Validator<DatabaseEntity>` can then be used as a `Validator<Order>`.
- **No marker:** the type is invariant, and neither substitution is allowed.

The checker enforces the marker on every member. A member that breaks it is a compile error on that member's line.
A private member may break the marker, and is then reachable only through `this`.

<!-- example enum-variance: alone
namespace App.EnumVariance;
-->
```csharp
public enum Outcome<out T>
{
    case Done(T value);
    public bool holds(T other) => false;   // compile error: `T` is declared `out`, so `holds` cannot take it in.
}
```

When a missing marker blocks a substitution, the error names the marker to add:

```text
PaginatedList<Order> cannot be used as PaginatedList<DatabaseEntity>.
TItem is only returned by PaginatedList, so declare it `out TItem`.
```

There is no variance at the point of use, such as a wildcard that takes any subtype of `T`.

### 11.2 Member names

Take `keyof T` where a method needs the name of a member of `T`, and pass it `nameof(T.member)`.

<!-- example guide-keyof -->
```csharp
public class Order
{
    public int total { get; set; } = 0;
}

public class Sorter<TRow : Object>
{
    public string by(keyof TRow column) => column;
}

public class Report
{
    public string sorted(Sorter<Order> sorter) => sorter.by(nameof(Order.total));
}
```

**`keyof T` is the type of the names of `T`'s readable members:** its properties, fields and methods, and the extern properties its plain PHP parent's `__get` gives (section 6.1). `T` is a class or a type parameter. Only `nameof` gives one: `nameof(Order.total)` has the type `keyof Order` (section 6.3). A `keyof Order` is a `string`, so it passes to a `string` parameter, joins a template, compares with `==` and keys a `Map`. A `keyof Order` parameter takes no other string, so a raw string is a compile error, and a member renamed later breaks the build where its name is passed:

<!-- example member-names: statements alone
namespace App.MemberNames;
import App.Order;
-->
```csharp
public class Sorter<T>
{
    public string by(keyof T column) => column;
}

Sorter<Order> sorter = new Sorter<Order>();
sorter.by(nameof(Order.total));        // compiles: nameof(Order.total) has type keyof Order
sorter.by("total");                    // compile error: a string isn't a keyof Order
string column = nameof(Order.total);   // compiles: a keyof Order is a string
```

A class inherits its parent's members, so a name of `DatabaseEntity`'s member is a name of `Order`'s: a `keyof DatabaseEntity` passes where a `keyof Order` is expected, and a `keyof Order` never passes where a `keyof DatabaseEntity` is. A `keyof T` compiles to PHP's `string`, and plain PHP receives the member's name. A member's name is one of the class's own names, so it reaches a plain PHP `literal-string` parameter, as a backed case's `value` does (section 24). A plain PHP method takes one through its `extern` line (section 23), as `Builder<TModel>.where(keyof TModel column, Any? value)` does.

## 12. Collections

Write `List<T>` for items in order, `Map<TKey, TValue>` for values by key and `Set<T>` for distinct items. Each is a value.

PHP# has three collection types: `List<T>`, `Map<TKey, TValue>` and `Set<T>`.

- They are values, as structs (section 10) and PHP's arrays are. Assigning or passing a collection copies it only when one side later writes to it.
- A `Map`'s key is any type with `==` and `hash()` (see **Map keys** below).

<!-- example copy-on-write: statements
List<Line> a = [new Line()];
Line line = new Line();
-->
```csharp
let b = a;
b.add(line);   // b is copied here, and a is unchanged
```
<!-- run copy-on-write
a.count();   // 1
b.count();   // 2
-->

**A method returns a new collection when its caller should see the change,** since a parameter never changes (section 2):

<!-- example changed-copy-returned: statements in Cart
List<Line> lines = [new Line()];
Line shipping = new Line();
-->
```csharp
public static List<Line> withShipping(List<Line> lines, Line shipping)
{
    return [...lines, shipping];
}

lines = Cart.withShipping(lines, shipping);   // the caller keeps the change
```

**A collection held in a property changes through the property's `set`.** `this.lines.add(line)` reads `lines`, changes the copy and writes it back through `set`. Code that cannot reach the `set` cannot change the collection, and a copy in a local changes only the local:

<!-- example property-collections: statements
Order order = new Order();
Line line = new Line();
-->
```csharp
public class Order
{
    public List<Line> lines { get; private set; } = [];
    public void add(Line line) { this.lines.add(line); }   // writes lines back through its private set
}

order.lines.add(line);    // compile error outside Order: lines has a private set
let copy = order.lines;
copy.add(line);           // compile error: `copy` is changed here and never read, so the change is lost.
```

### Collections from plain PHP

Declare the element types of a `List`, `Map` or `Set` that plain PHP passes in. PHP# checks them once, where the collection enters.

<!-- example guide-from-php -->
```csharp
public class Totals
{
    public int sum(Map<string, int> counts)
    {
        int total = 0;
        for (const [sku, count] of counts) {
            total += count;
        }

        return total;
    }
}
```

**Element types are checked where a collection enters PHP# from plain PHP,** not on every write. Plain PHP can change only its own copy, so a wrong element reaches PHP# code only by crossing in:

- a plain PHP caller passes a collection to a PHP# method
- a typed assignment takes a value that plain PHP returned
- plain PHP writes a PHP# property

At each crossing, the runtime checks every element once and throws a `TypeError` that names the element. An `int` where PHP# expects a `float` does not throw: it becomes a `float` (section 24). A call from PHP# to PHP# checks nothing at runtime, because the checker proved it.

**A plain PHP write into a PHP# property already holds the property's type,** by assignment, by reflection or through a reference, from a file without `strict_types` too, as every value that crosses into PHP# does. PHP's weak mode would store `5` in a `string` property as `"5"`, so a value of another type throws the `TypeError` that names the property and its type:

<!-- example plain-property-writes: statements -->
```php
$order = new App\Order();
$number = new ReflectionProperty(App\Order::class, 'number');
$number->setValue($order, 5);        // throws: "Cannot assign int to property App\\Order::$number of type string"
$order->number = 5;                  // compile error: number's set reaches namespace App and the namespaces below it
$held = &$order->number;
$held = 5;                           // throws: "Cannot assign int to reference held by property App\\Order::$number of type string"
$number->setValue($order, 'A-12');
$order->number;                      // "A-12"
```

**Plain PHP's write into a PHP# collection is checked too.** A `Map` or a `Set` PHP# code makes carries its type from when it is made, as `new` of a generic class does: a literal takes the type of where it lands, `entries()`, `groupBy()`, `associateBy()` and `toSet()` the type of their result, `filter()` its receiver's, and a PHP array that crosses into a typed place the type of that place. One plain PHP makes, as `new \Sharp\Map()`, takes its type at the first typed place that holds it, a property, a parameter or a return. Each keeps its one type from then on. A property's initial value that makes one whose type names a type parameter, as `Map<string, T> index = [:]`, runs in the constructor, and a static's for each type argument, so it has the object's or the type argument's type. A literal in a generic method whose place names the method's own type parameter, as `Map<string, TItem> made = [:]` in `build<TItem>()`, has the type argument of the call. So does a literal in a lambda written in that method, since the lambda sees its method's type arguments. A parameter's default runs with neither, so a `Map` or a `Set` it makes whose type names a type parameter has no type, and plain PHP's writes into it are not checked. A key and a value plain PHP writes into a `Map`, as `$larder->stock["k"] = "x"`, and an element it adds to a `Set` cross as a PHP array's entry does, and a wrong one throws the `TypeError` at the write. A write into a `List` property, as `$order->counts[] = "z"`, a write into a `Map`'s value, as `$larder->shelves["k"][] = "x"`, an index write, a nested write, a write through a reference, `sort()`, `array_push()` and `foreach` by reference, writes plain PHP's value. The next PHP# read of the property or of the `Map`'s entries, by an index, a loop, a method such as `values()` or `filter()`, `json_encode` or `serialize`, throws the `TypeError` that names its type and the element. So PHP# code never reads an element its type doesn't hold.

### PHP arrays as collections

Type a plain PHP array as the collection it is: a `List` for `int` keys, a `Map` for keys that are data.

**A plain PHP array keyed by `int` alone arrives as a `List`, renumbered.** PHP keeps an array's keys when a function such as `array_filter` drops elements, so plain PHP's `array<int, Person>` holds a list whose keys may have gaps. PHP# reads it as a `List<Person>` wherever it arrives, a return, a property read, an argument from a plain PHP caller and a property plain PHP writes, and its first element is at `0`. A place declared `Map<int, Person>` keeps the keys plain PHP gave. A shape whose keys are all `int`, as `list{int, int}` or `array{0: int, 1: int}`, is a `List` too, of its elements in order, and so is each array keyed by `int` alone that a shape's field, a `Map`'s value or a `List`'s element holds. An array keyed by `string` stays a `Map`. One keyed by `int|string`, as `array`, `array<V>` and `array<array-key, V>`, is a `List` or a `Map`, as a value plain PHP types as a list or a map, as `list<int>|array<string, int>`, is: it keeps the array plain PHP gave, so no `string` key is ever lost, and its keys decide what `is`, `as` and `Json.encode` see. A call of a plain PHP function whose declared result is conditional, as `array_slice`'s `($preserve_keys is true ? array<int, V> : list<V>)`, gives the type of the branch its arguments pick, so `array_slice(list, 1, null, true)` arrives as a `List` whose first element is at `0`, and one whose arguments pick no branch gives both. A PHP array that crosses into a `Map` keyed by `string` gives each `int` key back as its `string`, so `"5"` stays `"5"`.

<!-- example plain-list-arrival -->
```php
class Shelf
{
    /** @return array<int, Line> */
    public static function kept(): array { return array_filter([new Line(), null]); }

    /** @return array{0: int, 1: int} */
    public static function pair(): array { return [5, 6]; }

    /** @return array{attached: array<int, int>} */
    public static function changes(): array { return ['attached' => array_filter([0, 7, 8])]; }
}
```

<!-- example plain-list-arrival -->
```csharp
// app/Stubs/Shelf.sharp
namespace App.Stubs;

import App.Shelf;

extern Shelf uses none;
```

<!-- example plain-list-arrival: statements
string name = "attached";
-->
```csharp
for (const line of Shelf.kept()) { … }       // compiles: plain PHP's array<int, Line> is a List<Line>
List<Line> kept = Shelf.kept();             // compiles: kept[0] is the first kept line, whatever its key was
Map<int, Line> byKey = Shelf.kept();        // compiles: the Map keeps plain PHP's keys
List<int> pair = Shelf.pair();              // compiles: an int-keyed shape is a List
const sum = match (Shelf.pair()) { [int a, int b] => a + b, default => 0 };   // compiles: sum is 11
List<int> attached = Shelf.changes().get(name) ?? [];   // compiles: attached[0] is 7
```

<!-- example plain-list-or-map -->
```php
final class Bag
{
    /** @return array<string, array<string>> */
    public function messages(): array { return ['price' => ['The price must be at least 0.']]; }

    /** @return array */
    public function toArray(): array { return ['price' => ['The price must be at least 0.']]; }
}
```

<!-- example plain-list-or-map -->
```csharp
// app/Stubs/Bag.sharp
namespace App.Stubs;

import App.Bag;

extern Bag uses none;
```

<!-- example plain-list-or-map: statements
import Sharp.Encoding.Json;
const bag = new Bag();
-->
```csharp
const messages = bag.messages();
Json.encode(messages);                          // {"price":["The price must be at least 0."]}
messages as Map<string, List<string>>;          // the map, since each value is a list
string? first = null;
for (const lines of messages.values()) {
    lines.get(0);                               // compile error: `lines` is a `List<string>` or a `Map<int|string, string>`, since plain PHP's `array<string>` holds either, and `get` is a `Map`'s. Test it with `is` first.
    if (lines is List<string> list) {
        first = list[0];
    }
}
first;                                          // "The price must be at least 0."
const fields = bag.toArray();
const named = fields as Map<string, Any?>;      // the map, or null if plain PHP gave a list
```

**A `Map` literal passed to a plain PHP array shape is checked against the shape, key by key.** A `Map` literal whose keys are fixed at compile time, passed where a plain PHP parameter declares a shape, as `array{code: string, raw: bool}`, gives each key the shape declares a value of the key's type. A key the shape doesn't declare, unless the shape is open, a key it requires that the literal doesn't give, and a value of another type are each a compile error that names the shape and the key:

```text
template.compose(["code": part.code, "raw": part.raw]);   compiles
template.compose(["cod": part.code, "raw": part.raw]);    error: `array{'code': string, 'raw': bool}` has no key `'cod'`
template.compose(["code": part.code]);                    error: the shape requires the key `'raw'`
template.compose(["code": part.code, "raw": part.code]);  error: the shape holds `bool` under the key `'raw'`
```

**A `List` is not a `Map`, so a `List` value where only a `Map` is declared is a compile error,** as a `List` literal is: its keys are only its positions. A plain PHP value is the exception, since it holds the keys plain PHP gave it.

<!-- example list-not-map: statements
List<int> sizes = [3, 5];
-->
```csharp
Map<int, int> bySize = sizes;                 // compile error: a List is not a Map: its keys are only its positions
```

`as` to a collection type checks every element too, wherever the value came from, and gives null if any element is wrong (section 21).

<!-- example element-checks: statements
LegacyCart legacy = new LegacyCart();
Line shipping = new Line();
-->
```csharp
List<Line> lines = legacy.lines();            // plain PHP returned it: every element is checked here
lines = Cart.withShipping(lines, shipping);   // PHP# to PHP#: nothing is checked
```

### Collection literals

Write `[1, 2]` for a `List` and `["pear": 2]` for a `Map`.

**Literals:**

<!-- example collection-literals: statements
Line lineA = new Line();
Line lineB = new Line();
Plan pro = new Plan();
Plan team = new Plan();
-->
```csharp
const lines = [lineA, lineB];                  // List<Line>
const plans = ["pro": pro, "team": team];      // Map<string, Plan>, the same name: value rule as section 16
Map<string, Plan> empty = [:];                 // an empty Map
Set<string> tags = ["vip"];                    // the declared type makes it a Set
```

PHP's `["key" => value]` is not used, because `=>` is the lambda arrow.

**An empty literal, `[]` or `[:]`, with no declared type is a compile error,** because nothing says what it holds:

<!-- example empty-literals: statements alone -->
```csharp
let messages = [];                             // compile error: an empty literal needs a type: write the type of its elements, as in List<string> messages = []
List<string> messages = [];                    // compiles
```

**A `List` literal where a `Map` is declared, or a `Map` literal where a `List` is declared, is a compile error,** at a declaration, an assignment, a default, a return or an argument, because `[:]` and `[key: value]` write a `Map`, and `[]` and `[a, b]` write a `List` or a `Set`:

<!-- example literal-kinds: statements -->
```csharp
Map<string, int> counts = [];                  // compile error: `[]` is an empty List. An empty Map is written `[:]`.
List<string> tags = [:];                       // compile error: `[:]` is an empty Map. An empty List is written `[]`.
Map<int, string> names = ["a"];                // compile error: A Map literal is written `[key: value]`.
```

**A spread copies a collection into a literal,** and the collection's type decides what it means:

<!-- example spreads: statements
List<Line> open = [new Line()];
List<Line> closed = [new Line()];
string binary = "php";
string name = "migrate";
List<string> arguments = ["--force"];
Map<string, string> config = ["root": "/srv"];
Map<string, int> defaults = ["pro": 20];
Map<string, int> overrides = ["pro": 30];
Image image = new Image();
-->
```csharp
List<Line> lines = [...open, ...closed];                  // List: closed's lines follow open's
List<string> command = [binary, "artisan", name, ...arguments];
Map<string, string> options = [...config, "root": ""];    // Map: config's entries, then "root" set to ""
Map<string, int> limits = [...defaults, ...overrides];    // Map: a key in both takes overrides' value
const mixed = [...lines, ...options];                     // compile error: a literal cannot spread a List and a Map together
image.resize(...options);                                 // compile error: only a List spreads into a call
```

- A `List` spread appends its elements in order.
- A `Map` spread copies its entries. A later key replaces an earlier one, and no key is renumbered.
- A literal cannot spread a `List` and a `Map` together.
- Only a `List` spreads into a call (section 7).

### Indexing collections

Read a `List` with `list[i]`, which throws when the index is missing, and a `Map` with `map[key]`, which gives `null` when the key is missing.

<!-- example guide-indexing -->
```csharp
public class Stock
{
    public int first(List<int> counts) => counts[0];

    public int count(Map<string, int> stock, string sku) => stock[sku] ?? 0;
}
```

**Indexing:**

- A `List` read, `x[i]`, throws `ArgumentOutOfRangeException` when the index is missing, whatever follows it. `x.getOrNull(i)` is the safe read, so `x[i] ?? fallback` is a compile error that names `getOrNull`.
- A `Map` read, `x[key]`, gives `TValue?`, null when the key is missing.
- `x[i] = v` on a `List` replaces the element at `i`, and throws `ArgumentOutOfRangeException` past the end. Appending is `add`.
- `x[key] = v` on a `Map` inserts or replaces the key.
- A `List` index is an `int`. Any wider index, such as `int|string` or `Any`, is a compile error. A negative index is never in a `List`, so `items[-1]` throws `ArgumentOutOfRangeException`, and the last item is `items.last()`.

<!-- example index-rules: statements
List<Line> lines = [];
Line line = new Line();
Map<string, Plan> plans = [:];
Plan pro = new Plan();
List<int> items = [1, 2, 3];
int|string id = 1;
string plan = "pro";
-->
```csharp
const first = lines[0];       // throws ArgumentOutOfRangeException when lines is empty
lines[0] = line;              // replaces the element at 0; throws ArgumentOutOfRangeException when lines is empty
plans[plan] = pro;            // inserts or replaces
plans.count();                // compiles: reads plans
items[-1];                    // throws ArgumentOutOfRangeException: write items.last()
items.last();                 // the last item
items.getOrNull(5);           // null: index 5 is missing
items[5] ?? 0;                // compile error: a List read throws when the index is missing; write items.getOrNull(5) ?? 0
items[id];                    // compile error when id is int|string: a List index is an int
```

**A `List` index is a place,** so a changing method called through it changes the element the list stores: `grid[0].add(5)` adds to the list at index 0. A struct's fields never change (section 10), so `points[0].x = 5` stays a compile error. **A change through a `Map` index is a compile error,** because a `Map` read is a copy:

<!-- example index-changes: statements
List<List<int>> grid = [[1, 2], [3]];
Map<string, List<int>> stock = ["sku-1": [1]];
string sku = "sku-1";
-->
```csharp
grid[0].add(5);                               // changes the list stored at index 0
grid[0].count();                              // 3
stock[sku]?.add(5);                           // compile error: a Map read is a copy: read it, change it, and store it back
List<int> counts = stock[sku] ?? [];
counts.add(5);
stock[sku] = counts;                          // stores the changed list back
```

**A `Map` read gives `TValue?`, so it is handled where it is read,** with `??`, `?.`, `is`, `as`, `match` or `get`. A `Map` read used as a `TValue` is a compile error that names `??` and `get`:

<!-- example map-reads: statements alone
string plan = "pro";
public void charge(int price) { }
-->
```csharp
Map<string, int> prices = ["basic": 900, "pro": 2900];
int price = prices["pro"];                                  // compile error: handle a missing "pro" with ??, or read it with get
int price = prices[plan] ?? 0;                              // compiles: 0 when plan is missing
int price = prices[plan] ?? throw new UnknownPlan(plan);    // compiles: throws when plan is missing
if (prices[plan] is int price) { this.charge(price); }      // compiles: runs only when plan is present
int? maybe = prices.get(plan);                              // compiles: null when plan is missing
```

Data with fixed keys is a class, so a `Map` holds keys that come from outside, where a missing key is normal.

**A `Map` with nullable values reads as any `Map` does:** a read from `Map<string, int?>` gives `int?`, so a missing key and a stored null read the same. `map.has(key)` tells them apart.

<!-- example nullable-map-values: statements
string pro = "pro";
string team = "team";
-->
```csharp
Map<string, int?> limits = ["pro": null];
limits[pro] ?? 0;            // 0: the stored null
limits[team] ?? 0;           // 0: the missing key
limits.has(pro);             // true
limits.has(team);            // false
```

**A key read back out of a `Map<string, TValue>` is a `string`,** an all-digit key such as `"5"` included. This covers the key of `for (const [key, value] of map)` and of `keys()`.

<!-- example map-string-keys: statements
Map<string, int> stock = ["5": 1, "sku-2": 2];
-->
```csharp
void reserve(string sku, int count) { … }

for (const [sku, count] of stock) {   // stock is Map<string, int>, so sku is a string, even for the key "5"
    this.reserve(sku, count);
}
```

### `Map` keys

Key a `Map` with any type that has `==` and `hash()`, such as a `string`, an `int`, an enum or a struct.

<!-- example guide-map-keys -->
```csharp
public enum Phase
{
    case Paid;
    case Open;
}

public class Counts
{
    public int paid(Map<Phase, int> counts) => counts[Phase.Paid] ?? 0;
}
```

**Map keys:** anything with `==` and `hash()` (section 19) keys a `Map` and joins a `Set`. Two keys are one key when they are `==`, but for two numbers: every NaN is one key, though `NaN == NaN` stays false, and an `int` and a `float` are one key only when the `float` is exactly that whole number, though `==` converts the `int` to a `float` first. So `-0.0` and `0.0` are one key, and `2 ** 53 + 1` and `2.0 ** 53` are two. In a `Map<float, V>` an `int` key becomes a `float` where it enters, so the two differ only for a key type that holds both. A class value is one key per whole type, so `typeof(Box<Order>)` and `typeof(Box<Invoice>)` are two keys.

- A loop over the `Map` gives each key as the key type, as in `for (const [status, n] of counts)`, where `status` arrives as a `Status`. Writing the type, as in `const [Status status, int n]`, stays allowed. An inferred `Map`, such as a `groupBy` result, gives its keys back the same way.
- Plain PHP receives a `Map` or a `Set` as a PHP array wherever it gets one: a result, a value a generator yields, an argument, a property it reads, a value PHP# writes into a property plain PHP declares or an element of one, a constant and an attribute's argument, and so does each `Map` and `Set` a `List` or a `Map` holds, at every depth. A value crosses by what it is when the code runs, so that holds where the declared type is `Any`, `Any?`, a type parameter, an `Iterable` or a union that holds a `Map` too, at an `[Import]` call's argument as at plain PHP's. A `Map` is the array of its entries and a `Set` the list of its elements. A property it reads through `get_object_vars`, `get_mangled_object_vars`, `get_class_vars`, an `(array)` cast, `foreach`, `array_walk` or an `ArrayIterator` over the object, `ReflectionProperty::getValue` and `getRawValue`, after an `isInitialized()` or a `setValue()` too, and `ReflectionClass`'s static property reads is the array too, `empty()` tests that array, `var_export` prints it, and reflection gives each such property, parameter and result the type `array`. A reference plain PHP takes to an instance property whose type names each `Map` and `Set` it can hold, as `Map<string, Set<int>>` does and `Map<string, Any>` does not, is a reference to that array, as `ksort`, `$r = &$order->tags` and `foreach` by reference take one, and each array assigned through it must fit the property's type. PHP# code reading its own property still gets the `Map`, and a PHP array plain PHP writes there, directly or through a reference, becomes one again. A lazy `Iterable` reaches plain PHP as a `Traversable`, unread, and each element crosses as plain PHP reads it.
- A PHP array's keys are `int` or `string`, so a `Map` keyed by a backed enum gives each case's backing value as its key, as an array crossing the other way gives each backing value as its case. A `Map` keyed by anything else, a class, a struct, a collection or an enum without backing values, reaches plain PHP as the `Map` itself, the one collection plain PHP receives as the object. Passing it to a plain PHP parameter that names `array` is a compile error that names the parameter and the key type. `counts.count()` counts any `Map`, whatever its keys.
- Every other `Map` crosses as a PHP array, as one keyed by `int|string` or by a backed enum beside its backing type does. When two of its keys would become one PHP array key, as `5` and `"5"` do, or a backed enum case and its backing value, the crossing throws a `ArgumentException` that names both keys: "This `Map` holds both `5` and `"5"`, which plain PHP keeps as one key, so it can't become a plain PHP array". A case is named as `Shop.Level.Low`. It never keeps one entry and drops the other. Only the keys a `Map` holds show this, so the check runs where the `Map` crosses, and a `Map` with no two such keys costs nothing extra.

### `Map` keys in plain PHP

Declare what a plain PHP parameter takes, and a `Map` or a `Set` arrives there in that form.

- A plain PHP parameter that takes only objects, such as `\Countable`, `\Traversable`, `object` or an interface, takes the `Map` or the `Set` itself. One that names `array`, `iterable` or `mixed`, or declares no type, takes the PHP array. One typed by a `@template` takes what the template's bound takes, so `T of \Countable` takes the `Map` itself, and a `T` without a bound takes the PHP array. Passing a value that may be one of several collections, as a `Map<string, int>|Set<string>`, to a reference parameter that takes the PHP array is a compile error that names the parameter, since the array plain PHP writes back doesn't say which collection it is. A local of one collection, typed or declared with `let`, which holds the type of its first value for its whole life, goes there as its PHP array and comes back as that collection of what plain PHP wrote, so PHP's `ksort` gives a `Map<Status, int>` back keyed by its cases. A property plain PHP declares, on the class or a parent, and an element of one, takes what a parameter of its type takes, whether PHP# writes it with `=`, `??=` or another compound assignment, in an object initializer or a `with`, or through a collection method such as `add`, and a name a plain PHP class with `__set` declares no property for takes what `__set`'s value parameter takes. A function value gives a `Map` or a `Set` as a PHP array when the closure behind it is plain PHP, and as itself when it is PHP#.

<!-- example enum-map-keys -->
```csharp
// app/Status.sharp
namespace App;

public enum Status : string
{
    case Open = "open";
    case Paid = "paid";
    case Refunded = "refunded";

    public string label() => match (this) {
        Status.Open => "Awaiting payment",
        Status.Paid => "Paid",
        Status.Refunded => "Refunded",
    };
}
```

<!-- example enum-map-keys -->
```csharp
// app/OrderStats.sharp
namespace App;

public class OrderStats
{
    public Map<Status, int> countByStatus(List<Order> orders)
    {
        Map<Status, int> counts = [:];
        for (const order of orders) {
            counts[order.status] = (counts[order.status] ?? 0) + 1;
        }
        return counts;
    }

    public List<string> report(List<Order> orders)
    {
        List<string> lines = [];
        for (const [Status status, int n] of this.countByStatus(orders)) {   // status arrives as a Status
            lines.add(`${status.label()}: ${n}`);
        }
        return lines;
    }
}
```

<!-- example enum-map-keys: statements
OrderStats stats = new OrderStats();
List<Order> orders = [new Order()];
-->
```csharp
for (const [status, n] of stats.countByStatus(orders)) { … }   // compiles: status arrives as a Status, with no type written
for (const [status, group] of orders.groupBy(o => o.status)) { … }   // compiles: an inferred Map's keys arrive as Status too
Map<Username, Order> byUser = [:];                               // compiles: a struct whose every field has == keys a Map by its whole value
```

**Only a literal takes its collection type from where it lands.** A list literal passed where a `Set` or a tuple is expected becomes one. A literal that `??`, `? :` or a `match` arm gives lands where their value lands, so `Set<string> tags = given ?? ["vip"];` makes it a `Set`, as `Set<string> tags = ["vip"];` does. A `List` variable passed there is a compile error, and where a `Set` is expected the error names `toSet()`:

<!-- example set-arguments: statements in Tags -->
```csharp
public static void apply(Set<string> tags) { … }
Tags.apply(["vip", "new"]);                      // compiles: the literal becomes a Set
```

<!-- example set-variable-arguments: statements in Tags
List<string> picked = ["vip"];
-->
```csharp
public static void apply(Set<string> tags) { … }
Tags.apply(picked);                              // compile error: a List is not a Set; write picked.toSet()
```

### Collection methods

Call a collection's methods, as `lines.filter(…)` and `lines.count()`, never a PHP array function.

**Methods** of a collection:

<!-- example collection-read-methods: statements
List<Line> lines = [new Line()];
Line line = new Line();
-->
```csharp
lines.filter(l => !l.refunded).sumOf(l => l.amount);
lines.map(l => l.name);
lines.first(l => l.free);
lines.any(l => l.free);
lines.contains(line);
lines.groupBy(l => l.product.id);
lines.associateBy(l => l.id);
lines.sortedBy(l => l.amount);
lines.sortedBy(l => [l.product.id, l.amount]);
lines.sortedByDescending(l => l.amount);
lines.sortedWith((a, b) => a.amount <=> b.amount);
lines.minBy(l => l.amount);
lines.firstOrNull(l => l.free);
lines.indexOfFirst(l => l.free);
lines.partition(l => l.free);
lines.all(l => l.amount > 0);
lines.fold(0, (total, l) => total + l.amount);
lines.reversed();
lines.distinct();
lines.slice(1, 3);
lines.chunked(2);
lines.windowed(2);
```

- Methods that read return a new collection.
- `first` throws `InvalidOperationException` when nothing matches, and a `slice` range outside the list throws `ArgumentOutOfRangeException`, as a bare index read does. `firstOrNull` gives null instead. `minBy` and `maxBy` throw `InvalidOperationException` on an empty list, as `max()` does. A `chunked` or `windowed` size below 1 throws `ArgumentException`.
- A `sortedBy` key of type `T` or `T?` compiles exactly when `<` compiles on two non-null `T` values. The nullable part is allowed, and it sorts first. So does a key of `minBy`, `maxBy` and `sortedByDescending`. Every sort is stable, so equal keys keep their order.
- **A tuple key orders element by element:** `[l.product.id, l.amount]` sorts by the product, then by the amount. It compiles exactly when each element's type is a key, and a null element sorts first. A `List` that is no tuple has no order. `sortedWith` takes a comparison of two elements, below 0 when the first goes first, for any other order.
- A method takes on the effects of each function it is given (section 29), so `lines.map(l => l.name)` is pure.
- Methods that change a collection change it in place:

<!-- example collection-write-methods: statements
List<Line> lines = [new Line()];
Line line = new Line();
Map<string, Plan> plans = [:];
Plan pro = new Plan();
string plan = "pro";
-->
```csharp
lines.add(line);
lines.insert(0, line);
lines.remove(line);           // by value: the first equal element, and true when one was removed
lines.clear();
plans[plan] = pro;
plans.remove(plan);           // by key
lines.count();                // 0
plans.count();                // 0
```

A `List`'s `removeAt(i)` removes the element at index `i` and returns it, `removeFirst()` and `removeLast()` remove the first and the last element and return it, and `set(i, v)`, which `list[i] = v` runs, replaces the element at `i` and returns the one it replaced. Each throws `ArgumentOutOfRangeException` on an empty list or an index outside the list. A `Map`'s `set(key, value)`, which `map[key] = value` runs, inserts the key with the value, or replaces the value of an equal key. `isEmpty()` and `isNotEmpty()` tell whether a `List`, a `Map` or a `Set` holds no element.

### `parallel()`

Write `list.parallel().map(…)` when each element's work waits on the processor.

**`parallel()` runs a `List`'s `map` or `filter` on every core,** for work that waits on the processor, such as resizing each image of a list. It gives what `map` or `filter` on the list gives: the same values in the list's order, the same objects under `==`, and, when the function throws, the exception of the first element that throws.

<!-- example collection-parallel: statements
List<int> widths = [100, 200];
-->
```csharp
widths.parallel().map(width => width * 2);       // [200, 400]
widths.parallel().filter(width => width > 100);  // [200]
```
<!-- run collection-parallel
widths.parallel().map(width => width * 2);       // [200, 400]
widths.parallel().filter(width => width > 100);  // [200]
-->

The cores run the function at the same time, so it shares nothing it changes. Each is a compile error:

- **It has an effect,** or it is `async`: `parallel-effect`. `Async.parallel` runs I/O at once (section 34).
- **It changes something that existed before the call,** an element, a captured variable, an object either one holds, or a static: `parallel-shared-write`. It may change what it creates itself.
- **It calls what the checker can't see into,** a function value whose lambda isn't written in the call, or a plain PHP method on or with an object the function did not create: `parallel-unknown-call`. A method that takes a function and passes it to `parallel().map` is refused too. The check trusts a plain PHP method that is given nothing the function shares, so one that hands back an object its own static holds is not caught.
- **It uses a value that can't move from one core to another,** one of PHP's own objects, such as a `Dom.HTMLDocument` or a `DateTimeImmutable`, as an element, as its result, in a captured variable, or in a field of `this` it reads: `parallel-not-copied`. A `DateTime`, a `Decimal` and the collections do move.

### What each collection method does

Pick a method of `List`, `Map` or `Set` here before you write a loop for it.

**`List`, `Map` and `Set` each have the static `parse`,** called on the type, which reads a value as the collection it names and gives a `Result` with a `ParseError` when the value doesn't fit, as `List<Order>.parse(rows)` does (section 26).

**Each collection does the natural thing with a method:**

- `remove` removes a value from a `List` and a key from a `Map`.
- On a `List`, `remove(value)` removes the first element equal to `value` by `==` (section 19), renumbers the list, and returns `bool`: true when it removed one.
- `filter` renumbers what a `List` keeps, and keeps a `Map`'s keys.

<!-- example natural-remove: statements
List<Line> lines = [new Line()];
Map<string, Plan> plans = ["pro": new Plan()];
string present = "a";
string absent = "z";
-->
```csharp
List<string> tags = ["a", "b", "a"];
tags.remove(present);                 // true, and tags is ["b", "a"]
tags.remove(absent);                  // false, and tags is unchanged
tags.count();                         // 2
lines.filter(l => l.free);            // List<Line>, renumbered
plans.filter(p => p.active);          // Map<string, Plan>, keys kept
```

`contains`, a `List`'s `remove`, `indexOf` and `Set<T>` need `==` on the element type (section 19). Without it, they are a compile error.

**`flatMap` and `toList()`:** a `List`'s `flatMap` gives, in order, the elements of each `Iterable` its function gives. `toList()` gives the elements of any `Iterable` as a `List` of their own. A `Map` is an `Iterable` of its `[key, value]` entries, so both give a `Map`'s entries:

<!-- example flat-map-to-list: statements
List<List<int>> rows = [[1, 2], [], [3]];
List<List<int>> none = [];
Set<string> tags = ["vip", "new"];
Map<string, int> stock = ["tea": 3, "pie": 7];
List<Map<string, int>> shelves = [stock, ["jam": 1]];
-->
```csharp
rows.flatMap(row => row);              // [1, 2, 3]
none.flatMap(row => row);              // []
tags.toList();                         // ["vip", "new"]
stock.toList();                        // [["tea", 3], ["pie", 7]]
stock.values().toList();               // [3, 7]
shelves.flatMap(shelf => shelf);       // [["tea", 3], ["pie", 7], ["jam", 1]]
rows.flatMap(row => row.count());      // compile error: an int is no Iterable
List<int> counts = shelves.flatMap(shelf => shelf);   // compile error: the entries are [string, int]
```

### Joining, CSV and sorted collections

Join a `List<string>` with `join`, and map a list of anything else to strings first.

<!-- example guide-join -->
```csharp
public class Line
{
    public string of(List<int> sizes) => sizes.map((int size) => `${size}`).join(", ");
}
```

**`join` puts a separator between the strings of a `List<string>`.** Only a list of strings has it, so a list of anything else maps its elements to text first:

<!-- example list-join: statements
List<string> tags = ["vip", "new"];
List<int> ids = [3, 5];
-->
```csharp
tags.join(", ");                            // "vip, new"
ids.map(id => `#${id}`).join(" ");          // "#3 #5"
ids.join(", ");                             // compile error: only a List<string> has join
```

**`toCsv()` writes a `List<string>` as one CSV record of RFC 4180,** the write side of a `string`'s `parseCsv()`, which reads it back. A field that holds a comma, a quote, a carriage return or a line feed is quoted, with each quote doubled, and every other field is written as it is:

<!-- example list-csv: statements -->
```csharp
const record = ["A-1", "Mug, large", "12.50"].toCsv();
record.parseCsv().unwrap();                 // ["A-1", "Mug, large", "12.50"]
record.length();                            // 22: A-1,"Mug, large",12.50
```

**`SortedMap<TKey, TValue>` and `SortedSet<T>`, in `Sharp.Collections`, keep their keys in order.** Each has every member a `Map` or a `Set` has, and a loop reads it in key order. `first()` and `last()` give the value of the smallest and the largest key, or the smallest and the largest element, and throw `InvalidOperationException` on an empty one. `floor(key)` and `ceiling(key)` give the nearest key at or below `key` and at or above it, or null. `range(from, to)` gives the entries from `from` up to `to`, with `to` left out. They order by the key's `operator <=>`, as `<` orders two keys (section 19), or by a `Function<int(T, T)>` the constructor takes, which gives below 0 when its first key goes first. Two keys that order at 0 are one key. Without a comparison, a key whose class declares no `<=>` throws `ArgumentException` at its first comparison.

**`PriorityQueue<TElement, TPriority>`, in `Sharp.Collections`, gives the element of the lowest priority first:** `enqueue(element, priority)`, `dequeue()`, `peek()`, `count()` and `isEmpty()`. It orders its priorities as a `SortedMap` orders its keys, and gives elements of one priority in no set order. `dequeue()` and `peek()` throw `InvalidOperationException` on an empty queue:

<!-- example sorted-collections: statements
import Sharp.Collections.PriorityQueue;
import Sharp.Collections.SortedMap;
import Sharp.Collections.SortedSet;
-->
```csharp
const prices = new SortedMap<string, int>();
prices["pear"] = 4;
prices["apple"] = 5;
prices["fig"] = 2;
prices.keys();                              // ["apple", "fig", "pear"]
prices.first();                             // 5
prices.floor("banana");                     // "apple"
prices.ceiling("banana");                   // "fig"
prices.range("b", "p").keys();              // ["fig"]
const sizes = new SortedSet<int>((int a, int b) => b - a);
sizes.add(3);
sizes.add(9);
sizes.first();                              // 9: the comparison puts the largest first
const tasks = new PriorityQueue<string, int>();
tasks.enqueue("ship", 9);
tasks.enqueue("plan", 1);
tasks.dequeue();                            // "plan"
tasks.count();                              // 1
```

The complete method list is specified with the standard library.

### `Iterable<T>`

Take `Iterable<T>` where a method only loops over its input, so a `List` and a `Set` both go in.

<!-- example guide-iterable -->
```csharp
public class Sum
{
    public int of(Iterable<int> prices)
    {
        int sum = 0;
        for (const price of prices) {
            sum += price;
        }

        return sum;
    }
}
```

**`Iterable<T>` is anything a loop can read,** and it compiles to PHP's `iterable`. `List<T>` and `Set<T>` are `Iterable<T>`. A `Map<TKey, TValue>` is an `Iterable<[TKey, TValue]>` of its entries, and `values()` gives its values (section 17):

<!-- example iterables: statements
OrderReport report = new OrderReport();
Cart cart = new Cart();
-->
```csharp
public class OrderReport
{
    public int tally(Iterable<Order> orders)
    {
        let n = 0;
        for (const order of orders) { n += 1; }
        return n;
    }

    public List<string> paidNumbers()
    {
        Iterable<Order> orders = Order.query().cursor();   // Laravel's LazyCollection, read as an Iterable<Order>
        return orders
            .filter(o => o.paid)
            .map(o => o.number)
            .take(100)
            .toList();                                      // runs here, and reads rows only until it has 100
    }
}

report.tally(cart.orders);                  // compiles: a List<Order> is an Iterable<Order>
report.tally(Order.query().cursor());       // compiles: rows are read one at a time
Iterable<Order> rows = Order.query().cursor();
rows[0];                                    // compile error: an Iterable has no index
```

- **Lazy operations,** such as `filter`, `map` and `take`, return an `Iterable<T>`. They run only when `toList()` or a loop reads the result.
- **A lazy plain PHP source,** such as a generator or Laravel's `LazyCollection`, is checked element by element as it is read, so each element is checked where it enters PHP# (section 11).
- **The lazy operations apply to every `Iterable<T>` implementation:** a PHP# class that names `Iterable<T>` and a plain PHP `Traversable`, such as Laravel's `LazyCollection`. The class's own member of the same name wins, so `Order.query().cursor().filter(…)` runs `LazyCollection`'s own `filter`, and `toList()`, which it doesn't declare, is the lazy operation. Held as an `Iterable<T>`, as `orders` is above, the value has only the lazy operations.

**A class is an `Iterable<T>` when its header names `Iterable<T>` and it declares `Iterable<T> elements()`.** `elements()` returns an `Iterable` or uses `yield`. A loop, `toList()` and the lazy operations read `elements()`, and the object is an `Iterable<T>` everywhere one is taken, carrying its element type as every PHP# generic does. A class that names `Iterable<T>` and declares no `elements()` is a compile error that names the member:

<!-- example iterable-classes -->
```csharp
// app/Bag.sharp
namespace App;

public class Bag<TItem> : Iterable<TItem>
{
    private List<TItem> items = [];

    public void add(TItem item) { this.items.add(item); }

    public Iterable<TItem> elements() => this.items;       // the one member Iterable<T> asks for; a body with yield works too
}
```

<!-- example iterable-classes -->
```csharp
// app/Tally.sharp
namespace App;

public class Tally : Iterable<[string, int]>
{
    private Map<string, int> counts = ["tea": 3, "pie": 7];

    public Iterable<[string, int]> elements() => this.counts;   // a Map is an Iterable of its entries
}
```

<!-- example iterable-classes -->
```csharp
// app/Crate.sharp
namespace App;

public class Crate : Iterable<int> { }                     // compile error: Crate is an Iterable<int> and declares or inherits no elements()
```

A struct names `Iterable<T>` as a class does, and an interface that names it asks each class that implements it for `elements()`. Plain PHP reads the object through the `getIterator()` PHP# writes for it, so the type declares no `getIterator()` of its own.

<!-- example iterable-classes -->
```csharp
// app/Feed.sharp
namespace App;

public interface Feed<TItem> : Iterable<TItem> { }         // compiles: each class that implements Feed declares elements()
```

<!-- example iterable-classes -->
```csharp
// app/Countdown.sharp
namespace App;

public struct Countdown : Iterable<int>
{
    public Countdown(public int from { get; }) { }

    public Iterable<int> elements() => [this.from, this.from - 1];   // compiles: a struct is an Iterable<int> too
}
```

<!-- example iterable-classes: statements
public class Tallies { public int tally(Iterable<Order> orders) { let n = 0; for (const order of orders) { n += order.total; } return n; } }
Tallies report = new Tallies();
Order paid = new Order();
-->
```csharp
const bag = new Bag<Order>();
bag.add(paid);
let count = 0;
for (const order of bag) { count += 1; }                   // compiles: a Bag<Order> is an Iterable<Order>
bag.filter(o => o.paid).toList().count();                  // compiles: Iterable<T>'s lazy operations
report.tally(bag);                                         // compiles: tally takes an Iterable<Order>
for (const [name, n] of new Tally()) { count += n; }       // compiles: each element is a [string, int]
Any? held = bag;
held is Iterable<Order>;                                   // true, read from Bag's type argument with no element read
```

**Plain PHP receives the object as a `Traversable` whose `foreach` reads `elements()`.** An element that is a `[key, value]` tuple comes as that key and value, as a `Map` reaches plain PHP as the array of its entries, and any other element comes under the keys 0, 1, 2 and on. So plain PHP's `foreach ($tally as $pair)` gets only the value of each pair, as it does for a `Map`:

<!-- example iterable-classes: statements -->
```php
$bag = new App\Bag();
$bag->add(new App\Order());
$bag instanceof Traversable;                // true
foreach ($bag as $i => $order) { }
$i;                                         // 0
iterator_to_array(new App\Tally());         // ["tea" => 3, "pie" => 7]
```

### `yield`

Return `Iterable<T>` and write `yield value;` to produce values one at a time, as a loop reads them.

<!-- example guide-yield -->
```csharp
public class Numbers
{
    public Iterable<int> doubled(List<int> values)
    {
        for (const value of values) {
            yield value * 2;
        }
    }
}
```

**`yield` produces an `Iterable<T>` lazily.** A method that returns `Iterable<T>` produces its next value with `yield value;`, and every element of another `Iterable<T>` with `yield ...other;`:

<!-- example yield: statements
OrderImport importer = new OrderImport([], new Order());
-->
```csharp
import Illuminate.Support.Facades.File;

public class OrderImport
{
    public OrderImport(private List<Order> pending, private Order latest) { }

    public Iterable<Result<List<string>, ParseError>> rows(string path)
    {
        for (const string line of File.lines(path)) {
            yield line.parseCsv();                   // compiles: each row is a Result<List<string>, ParseError>
        }
    }

    public Iterable<Order> all()
    {
        yield ...this.pending;                       // every pending order, in order
        yield this.latest;                           // then the latest one
    }

    public List<Result<List<string>, ParseError>> preview() => this.rows("orders.csv").take(100).toList();   // reads only the first 100 lines
}

importer.rows("missing.csv");                                    // runs nothing yet: the missing file throws when a loop reads the rows
public Iterable<Order> numbers() { yield this.latest.number; }   // compile error: a string is not an Order
public List<Order> recent() { yield this.latest; }               // compile error: yield needs a method that returns Iterable<T>
```

- **Each yielded value is checked against `T`.**
- **A method with `yield` is read once,** so a loop over one that was read past its first element throws.
- **`yield ...other;` replaces PHP's `yield from`,** with PHP#'s spread. `other` is an `Iterable<T>`.
- **The body runs only when a loop or `toList()` reads the result,** so an error inside it surfaces at the loop, not at the call.
- **A method with `yield` compiles to a PHP generator.** PHP's `send()` and two-way generators are not part of PHP#, so `yield` is a statement and gives no value back.

## 13. `readonly`

Write `readonly` on a type to say that the code it is given to cannot change the value.

`readonly` has one rule throughout the language:

- **Before a type,** it makes that value readonly.
- **After a method's parameters,** it makes `this` readonly inside that method.

<!-- example readonly-positions: members
private Customer owner = new Customer();
-->
```csharp
public void render(readonly Order order)          // the parameter
public readonly Customer customer => this.owner;  // the returned value
public Money totalIn(string currency) readonly    // this, inside the method
public readonly Customer buyer() readonly         // both
```

**Through a `readonly` value, only reading is allowed:**

- property `get` accessors
- methods marked `readonly`

Setters and unmarked methods are compile errors. **`readonly` holds only types PHP# checks,** so a plain PHP class under `readonly` is a compile error:

<!-- example readonly-values: members -->
```csharp
import Illuminate.Database.Eloquent.Model;

public class Order
{
    public string number { get; set; } = "";
    public Money totalIn(string currency) readonly { … }
    public void markPaid() { … }
}

public void render(readonly Order order)
{
    const number = order.number;   // compiles: a get accessor
    order.totalIn("USD");      // compiles: totalIn is marked readonly
    order.markPaid();          // compile error: markPaid is not marked readonly
    order.number = "A-1";      // compile error: order is readonly
}

public void show(readonly Model model) { … }   // compile error: Model is a plain PHP class, which PHP# does not check
```

**Readonly reaches everything read through it.** A property read through a `readonly` value is also `readonly`, so `order.lines` is readonly when `order` is.

- `order.lines.add(line)` writes `lines` back through its `set` (section 12), so through a `readonly` `order` it is a compile error.
- A copy in a local belongs to the local. After `let copy = order.lines`, `copy.add(line)` is allowed and leaves `order` unchanged.
- The objects inside that copy stay readonly.

**A readonly value never goes where a writable one is expected.** Passing, returning or storing it is a compile error that names the `readonly` to declare:

<!-- example readonly-stays-readonly: members -->
```csharp
public Order give(readonly Order order) => order;   // compile error: declare the return type `readonly Order`
```

**A `readonly` method is checked as if `this` were a `readonly` value.** Inside it, `this` cannot be written, and only other `readonly` methods can be called on it. An override or an implementation of a `readonly` method is `readonly` too, so a call through a readonly value never runs a body that changes `this`:

<!-- example readonly-overrides -->
```csharp
// app/Shape.sharp
namespace App;

public class Shape
{
    public virtual int area() readonly => 0;
}
```

<!-- example readonly-overrides -->
```csharp
// app/Square.sharp
namespace App;

public class Square : Shape
{
    public override int area() => 1;   // compile error: Square.area overrides the readonly Shape.area, so declare it `area() readonly`
}
```

### `readonly` methods

Write `readonly` on a method that changes nothing, and drop a `readonly` that cannot matter, which is a compile error.

<!-- example readonly-method: members -->
```csharp
public int size { get; set; } = 0;
public int doubled() readonly => this.size * 2;      // compiles: it changes nothing
```

**A `readonly` that can't matter is a compile error,** as a `?` that can't matter is: before a type whose value never changes, an `int`, a `string`, an enum, a struct, a function type or a collection of them, in `is` or `as`, and after the parameters of a method with no `this` to keep:

<!-- example readonly-cannot-matter: members -->
```csharp
public int count(readonly List<int> numbers) => 0;   // compile error: a List<int> never changes, so write List<int>
```

**A method's `readonly` is its last clause,** after `on` and `uses`, because it talks about the `this` inside the body. Anywhere else it is a compile error that says to write it last:

<!-- example readonly-last-clause -->
```csharp
// app/Quotes.sharp
namespace App;

public interface Quotes
{
    Money quote(Cart cart) uses Http readonly;   // compiles: readonly is the last clause
    Money price(Cart cart) readonly uses Http;   // compile error: write readonly last
}
```

**Operators, `int hash()` and `string toString()` are readonly by definition.** The language runs them on readonly values with no marker, so a body that changes an operand or `this` is a compile error, and an operator that returns an operand declares its return type `readonly`:

<!-- example readonly-by-definition -->
```csharp
// app/Points.sharp
namespace App;

public class Points
{
    public int count { get; set; } = 0;

    public static Points operator +(Points a, Points b)
    {
        a.count += b.count;                       // compile error: an operator's operands are readonly
        return new Points();
    }

    public static readonly Points operator -(Points a, Points b) => a;   // compiles: it returns a readonly operand

    public int hash() => this.count++;            // compile error: hash() is readonly
    public string toString() => "points";         // compiles
}
```

**A missing marker is a compile error that names the fix:**

```text
render cannot call order.totalIn: order is readonly.
totalIn does not change Order, so declare it `totalIn(string currency) readonly`.
```

**Fields, properties and classes use `{ get; }`, not `readonly`.** A get-only property already cannot be reassigned. `readonly` on a field, a promoted constructor parameter or a class is a compile error that names `{ get; }`:

<!-- example readonly-fields -->
```csharp
// app/Invoice.sharp
namespace App;

public class Invoice
{
    private readonly Money total;                       // compile error: declare a get-only property with { get; }
}
```

<!-- example readonly-fields -->
```csharp
// app/Bill.sharp
namespace App;

public class Bill
{
    public Bill(public readonly Money due) { }          // compile error: declare a get-only property with { get; }
}
```

<!-- example readonly-fields -->
```csharp
// app/Quote.sharp
namespace App;

public class Quote
{
    public Quote(public Money due { get; }) { }         // compiles
}
```

<!-- example readonly-fields -->
```csharp
// app/Receipt.sharp
namespace App;

public readonly class Receipt { … }                     // compile error: declare its properties with { get; }
```

`readonly struct` is a compile error too, because every struct is already read-only (section 10).

## 14. Functions as values

Write `Function<int(int)>` for a parameter or a field that holds a function, and pass it a lambda.

<!-- example guide-function-values -->
```csharp
public class Prices
{
    public int apply(int cents, Function<int(int)> rate) => rate(cents);

    public int doubled(int cents) => this.apply(cents, (value) => value * 2);
}
```

### 14.1 Function types

Write a function's type as `Function<ReturnType(ParameterTypes)>`.

A function type is written as `Function<ReturnType(ParameterTypes)>`, in the same order as a method declaration. One name covers every case, including functions that return `void`. Its effects go inside the brackets, after the parameter types, as in `Function<Charge(Cart) uses Http>` (section 29).

<!-- example function-types: members -->
```csharp
public Function<Money?(readonly Line, string)> priceOf { get; } = (line, currency) => null;
public Function<void(Order)>? onPaid { get; } = null;
public Function<bool(Order)> eligibleFor(Account account);
```

**A function fits a function type when it takes every parameter the type passes.** A function for a type that returns `void` gives no value, and the result of a call that returns `void` is no value to use:

<!-- example function-fit: statements
List<int> seen = [];
-->
```csharp
Function<int(int, int)> pair = (int a) => a;        // compile error: Function<int(int, int)> takes 2 parameters, and this lambda takes 1
Function<void(int)> sink = (int n) => n * 2;        // compile error: this lambda gives a value
Function<void(int)> record = (int n) => seen.add(n);
const kept = seen.clear();                          // compile error: seen.clear() returns nothing
```

**Any expression that gives a function is called the same way,** with the arguments in parentheses after it: a list element, a call's result, a conditional or a lambda.

<!-- example function-calls: statements
List<Function<int(int)>> steps = [(int n) => n + 1, (int n) => n * 2];
bool doubles = true;
-->
```csharp
const adder = (int a) => (int b) => a + b;
int first = steps[0](5);                             // 6
int picked = (doubles ? steps[1] : steps[0])(5);     // 10
int sum = adder(2)(3);                               // 5
```
<!-- run function-calls
first;    // 6
picked;   // 10
sum;      // 5
-->

### 14.2 Lambdas

Write a lambda as `x => x + 1`, with parameter types only where the checker cannot infer them.

A lambda is written as a bare arrow. Parameter types are optional when the checker can infer them.

<!-- example lambdas: statements
List<Line> lines = [new Line()];
int minimum = 500;
-->
```csharp
lines.filter(l => !l.refunded);
const check = (Order order) => order.total >= minimum;
const price = (readonly Line line, string currency) => {
    if (line.free) { return Money.zero(currency); }
    return line.product.priceIn(currency);
};
```

A lambda captures the variables it uses from around it, with no `use` list. It captures the variable itself, not a copy:

<!-- example capture-by-reference: statements -->
```csharp
let count = 0;
const increment = () => { count += 1; };
increment();   // count is now 1
```
<!-- run capture-by-reference
count;   // 1
-->

A lambda that changes a captured collection, with `add`, `insert`, `remove`, `clear` or an index write, changes the variable itself:

<!-- example capture-and-change: statements
List<int> numbers = [1, 2, 3];
-->
```csharp
List<int> seen = [];
numbers.filter(n => { seen.add(n); return true; });   // seen now holds every number
```
<!-- run capture-and-change
seen.count();   // 3
-->

### 14.3 Methods as values

Name a method without parentheses to pass it as a function, as `names.map(Str.slug)`.

A method named without parentheses is a function value. It is found when the code runs, so it works when the class lives in another file. PHP writes this as `Str::slug(...)`.

<!-- example method-values: statements
import Illuminate.Support.Str;
List<string> names = ["Spring Sale"];
-->
```csharp
names.map(Str.slug);
```

A method of a `List`, `Map` or `Set`, an extension method (section 26) and a plain PHP function are values the same way, as in `allowed.contains`, `name.trim` and `Pdf.render` (section 23). A collection is a value (section 12), so a collection's method value holds the collection as it was when the value was made:

<!-- example method-value-kinds: statements
List<int> allowed = [1, 3];
-->
```csharp
const has = allowed.contains;
allowed.add(5);
List<int> kept = [1, 2, 5].filter(allowed.contains);   // [1, 5]
```
<!-- run method-value-kinds
has(5);        // false
kept;          // [1, 5]
-->

**A method that changes a collection is no function value**, since it would change only that copy. A lambda that calls it changes the collection itself:

<!-- example changing-method-values: statements
List<int> seen = [];
-->
```csharp
const add = seen.add;                       // compile error: write a lambda that calls it, as in value => seen.add(value)
const record = (int value) => seen.add(value);
```

**A plain PHP function that changes a variable it is given is no function value,** since PHP# passes every argument by value. A call that would pass it a PHP# variable to change is an error too:

<!-- example by-reference-functions -->
```php
namespace Vendor\Lists;

function reorder(array &$items): bool { return sort($items); }
```

<!-- example by-reference-functions: statements
import Vendor.Lists;
List<int> numbers = [3, 1, 2];
-->
```csharp
const reorder = Lists.reorder;              // compile error: Lists.reorder changes the variable it is given
Lists.reorder(numbers);                     // compile error: Lists.reorder changes the variable it is given, so numbers can't go there
List<int> sorted = numbers.sortedBy(n => n);
```
<!-- run by-reference-functions
sorted;   // [1, 2, 3]
-->

A plain PHP class may have both a property and a method of one name. Reading the name gives the property, as in PHP, except where the code takes the read as a function and the property's type doesn't fit that function type. There the read gives the method's value, as in `names.map(gadget.label)`, where `label` is both a `string` property and a method.

#### Properties of plain PHP classes

Read a property that a plain PHP class's `__get` gives once its `@property` or `@property-read` doc states the type.

**A plain PHP class that defines `__get` has the properties it reads,** as an Eloquent model has the relations it loaded. A property's type is the one an `@property` or `@property-read` line on the class or its parents gives it, and `Any?` without one. `subscription.contact` reads the property, as `$subscription->contact` does in PHP, even when the class has a method `contact`. By the rule above, the read gives the method's value only where the code takes it as a function. `subscription.contact()` calls the method.

<!-- example magic-properties -->
```php
/** @property-read Contact $contact */
class Subscription
{
    public function contact(): Contact { return new Contact(); }
    public function owner(): Contact { return new Contact(); }
    public function __get(string $name): mixed { $loaded = new Contact(); $loaded->name = $name; return $loaded; }
}
```

<!-- example magic-properties -->
```csharp
// app/Stubs/Subscription.sharp
namespace App.Stubs;

import App.Subscription;

extern Subscription uses none;
```

<!-- example magic-properties: statements
Subscription subscription = new Subscription();
-->
```csharp
Contact contact = subscription.contact;              // compiles: the @property-read line types it
const owner = subscription.owner;                    // compiles: Any?
Function<Contact()> load = subscription.owner;       // compiles: the method, where a function is taken
Contact loaded = subscription.owner();               // compiles: calls the method
```
<!-- run magic-properties
contact.name;                // "contact"
(owner as Contact)?.name;    // "owner"
load().name;                 // "Ada"
loaded.name;                 // "Ada"
-->

A read typed `Any?` this way compiles as written, and an `as`, an `is` or a `match` states its type, as in `Contact? owner = subscription.owner as Contact;`. A write to such a property takes any value. A read after a write is still what `__get` gives back, so `row.count = "7"; return row.count;` reads `Any?`, not `string`.

A declared property the code can't read, such as an Eloquent model's protected `table` or `hidden`, is the property `__get` reads, as plain PHP reads it from outside the class.

**A `.sharp` class whose plain PHP parent defines `__get` or `__set` reaches a property they serve only through an `extern` property,** or through a declaration of the library, as a real property or an `@property` line. A read or a write of any other name is a compile error that names the `extern` property to write, so a misspelled column never compiles: "`Booking` has no property `guest`. Declare it: `public extern … guest { get; }`." A write names the type of the value it writes, as in `public extern string emial { get; set; }`.

<!-- example magic-property-models -->
```php
/** @property-read Contact $host */
abstract class Model
{
    public function __get(string $name): mixed { $loaded = new Contact(); $loaded->name = $name; return $loaded; }
}
```

<!-- example magic-property-models -->
```csharp
// app/Booking.sharp
namespace App;

public class Booking : Model
{
    public string hostName() => this.host.name;                        // compiles: the @property-read line declares it
    public string guestName() => (this.guest as Contact)?.name ?? "";   // compile error: `Booking` has no property `guest`. Declare it: `public extern … guest { get; }`.
}
```

#### Properties behind `__get` and `__set`

Declare an `extern` property to state the type of one a plain PHP parent gives through `__get` and stores through `__set`.

**A `.sharp` class states the type of a property its plain PHP parent's `__get` gives and `__set` stores with an `extern` property,** as in `public extern Collection<int, Product> products { get; }` or `public extern string email { get; set; }` on an Eloquent model. It holds no value and takes no modifier but its access, and its `set` may narrow its own access, as in `{ get; private set; }`. PHP declares no property for it, so a read reaches `__get` and a write reaches `__set`. The read has the declared type, and the value `__get` gives is checked against it where it enters PHP#, so a value of another class throws `TypeError` there. A write is checked against the declared type and passed to `__set` as it is: converting a value for storage is the parent's own job, as an Eloquent cast is. `[Key("total_cents")]` names the key `__get` and `__set` receive when it differs from the property's name. It may share its name with a method, as a model's relation `products()` and the relation `products` its `__get` loads do, the one exception to the rule that one name declares one member. A class that inherits no `__get` has no such property, and one that inherits no `__set` has none with `set`, so either is a compile error.

<!-- example extern-properties -->
```php
abstract class Catalogue
{
    private array $stored = [];

    public function __get(string $name): mixed
    {
        if (array_key_exists($name, $this->stored)) {
            return $this->stored[$name];
        }
        $loaded = new Contact();
        $loaded->name = $name;

        return $loaded;
    }

    public function __set(string $name, mixed $value): void { $this->stored[$name] = $value; }
}
```

<!-- example extern-properties -->
```csharp
// app/Listing.sharp
namespace App;

public class Listing : Catalogue
{
    public extern Contact seller { get; }

    [Key("price_cents")]
    public extern int priceCents { get; set; }

    public Contact seller() => new Contact();

    public string sellerName() => this.seller.name;      // compiles: the extern property types the read __get gives

    public int reprice(int cents)
    {
        this.priceCents = cents;                         // compiles: __set stores it under "price_cents"
        return this.priceCents;
    }
}
```
<!-- run extern-properties
new Listing().sellerName();    // "seller"
new Listing().seller().name;   // "Ada"
new Listing().reprice(900);    // 900
-->

<!-- example extern-property-errors -->
```csharp
// app/Banner.sharp
namespace App;

public class Banner
{
    public extern Contact seller { get; }               // compile error: `Banner.seller` is `extern`, the property a plain PHP `__get` gives, and `Banner` inherits no `__get`.
}
```

<!-- example extern-property-shapes -->
```php
abstract class Gallery
{
    public function __get(string $name): mixed { $loaded = new Contact(); $loaded->name = $name; return $loaded; }
}
```

<!-- example extern-property-shapes -->
```csharp
// app/Auction.sharp
namespace App;

public class Auction : Gallery
{
    public extern Contact buyer { get; set; }           // compile error: `Auction.buyer` has `set`, which a plain PHP `__set` stores, and `Auction` inherits no `__set`.
}
```

#### Stored properties and held functions

Under a plain PHP parent with `__get` and `__set`, such as an Eloquent model, write `extern` on a property the parent stores, and `private` on a field the class keeps.

<!-- example guide-stored-property -->
```php
abstract class Cabinet
{
    private array $stored = [];

    public function __get(string $name): mixed { return $this->stored[$name] ?? ''; }

    public function __set(string $name, mixed $value): void { $this->stored[$name] = $value; }
}
```
<!-- example guide-stored-property -->
```csharp
public class Invoice : Cabinet
{
    public extern string reference { get; set; }

    private int printed = 0;

    public int print()
    {
        this.printed = this.printed + 1;

        return this.printed;
    }
}
```

**A property a class keeps in memory where its plain PHP parent stores every other one is a compile error,** unless it is private. On a class whose parent defines `__get` and `__set`, as an Eloquent model's does, a property that isn't `extern` holds its value in the object and never reaches the parent's storage, so it would never be saved. The error names both fixes: "`Invoice`'s parent `Ledger` stores properties through `__get` and `__set`, so a public `number` would never be saved." A property the parent declares itself, as Eloquent's `table`, stays the parent's.

<!-- example stored-properties -->
```php
abstract class Ledger
{
    private array $stored = [];

    public function __get(string $name): mixed { return $this->stored[$name] ?? null; }
    public function __set(string $name, mixed $value): void { $this->stored[$name] = $value; }
}
```

<!-- example stored-properties -->
```csharp
// app/Invoice.sharp
namespace App;

public class Invoice : Ledger
{
    public extern string reference { get; set; }        // compiles: __set stores it
    private int printed = 0;                            // compiles: the class's own memory
    public string number { get; set; } = "";            // compile error: `Invoice`'s parent `Ledger` stores properties through `__get` and `__set`, so a public `number` would never be saved.
    public int prints() => this.printed;
}
```

**A field or property holding a `Function` is called like a method** when the class has no method with that name. A `.sharp` class cannot declare a method and a field or property with the same name, or inherit one from a `.sharp` class and declare the other, so `this.discount(…)` always has one meaning. An `extern` property is the exception, since PHP reads it through `__get` and never calls it. A plain PHP class may declare both, as Eloquent's `Model` declares the field `$casts` and the method `casts()`. PHP runs a call of the name as the method and a read as the field, PHP# code does too, and a `.sharp` class below it overrides either one.

<!-- example function-fields: statements
int price = 900;
-->
```csharp
private Function<int(int)> discount = (int amount) => amount - 100;
int paid = this.discount(price);       // calls the function in discount, since there is no discount method
```

The field or property is read before the arguments run. An argument that replaces `discount` doesn't change which function runs.

### 14.4 Null operators

Write `a ?? b` for a fallback, `a?.b` to read through a possible `null`, and `?? return` or `?? continue` to stop.

- **`a ?? b`:** `b` when `a` is null.
- **`a ??= b`:** assigns `b` only when `a` is null.
- **`a?.b`:** reads `b`, or gives null when `a` is null. PHP writes this as `?->`. A null `a` skips the rest of the chain, so in `a?.items[0].name` only `a` may be null, and a second `?.` on a link that is never null is a compile error.
- **`a?.b = c`:** writes `b` only when `a` is not null, as `=`, every compound assignment, `++`, `--` and an index write such as `a?.tags["vip"] = true` do.
- **`f?.(x)`:** calls `f` only when it is not null.
- **`a ?? throw …`, `a ?? return`, `a ?? continue` and `a ?? break`:** leave when `a` is null. `return` takes a value when the method returns one.

<!-- example leave-on-null: members
private Map<string, int> prices = [:];
private Map<int, Customer> customers = [:];
private void charge(Customer customer, int price) { }
-->
```csharp
public void renewAll(List<int> customerIds, string plan)
{
    int price = this.prices[plan] ?? return;                // no such plan: nothing to renew
    for (const id of customerIds) {
        Customer customer = this.customers[id] ?? continue; // skip ids with no customer
        this.charge(customer, price);
    }
}
```

**The rest of the chain reads a `?.` receiver as not null,** because it runs only when the receiver is not null. An argument, an index, or the value a write stores after `step?.` uses `step` with no second `?.`. After the chain, `step` may be null again, whatever the skipped part tested or assigned.

<!-- example null-safe-rest-of-chain: statements
public class Router { public string route(string label) => label; }
public class Step { public string title { get; set; } = ""; public Router router { get; } = new Router(); public List<string> labels { get; set; } = []; public string label() => this.title; public int last() => 0; public string route(string label) => label; }
public class Steps { public Step? find(int id) => id == 1 ? new Step() : null; }
private Steps steps = new Steps();
-->
```csharp
Step? step = this.steps.find(1);                    // null when no step has this id
string? routed = step?.route(step.label());         // compiles: step is not null in the arguments
string? passed = step?.router.route(step.label());  // compiles: nor further along the chain
string? named = step?.labels[step.last()];          // compiles: nor in an index
step?.title = step.label();                         // compiles: nor in the value a write stores
string? titled = step?.route(step.title);           // compiles: nor when the argument reads a property
string title = step.title;                          // compile error: after the chain, step may be null
```

**A `?.` receiver that is a property is read again in the rest of the chain, at its declared type,** because a property never narrows (section 21). Read it into a local first, which the chain then reads as not null.

<!-- example null-safe-property-receiver: statements
public class Step { public string label() => "step"; public string route(string label) => label; }
private Step? current = null;
-->
```csharp
string? again = this.current?.route(this.current.label()); // compile error: this.current is read again, as Step?
Step? step = this.current;                                 // one read, into a local
string? routed = step?.route(step.label());                // compiles: step is not null in the arguments
```

**A write through `?.` happens only when every `?.` receiver on its left is not null.** When one is null, nothing is written, and neither the right side nor a `set` body runs. Each receiver runs once, and the write goes to the object it tested, so `this.orders.find(id)?.note = "gift"` calls `find` once.

**An index into a collection that may be null is an error,** read or written, as a member read on a value that may be null is. Test the collection first, as in `if (tags != null)`.

<!-- example null-safe-writes: statements
public class Customer { public string name { get; set; } = ""; }
public class Item { }
public class Order { public string note { get; set; } = ""; public List<Item> items { get; set; } = []; public int total { get; set; } = 0; public Customer customer { get; } = new Customer(); }
public class Orders { public Order? find(int id) => id == 1 ? new Order() : null; }
private Orders orders = new Orders();
private int fee() => 5;
int id = 1;
Item item = new Item();
-->
```csharp
Order? order = this.orders.find(id);                 // null when no order has this id
order?.note = "gift";                                // compiles: sets note when order exists, does nothing when it's null
order?.items.add(item);                              // compiles: already allowed today, a call through ?.
order?.total += this.fee();                          // compiles: fee() runs only when order exists
order?.customer.name = "Ada";                        // compiles: skips when order is null; customer is not nullable
```

**A `?` or a null check that cannot matter is a compile error:** a null check, `?.` or `??` on a value whose type has no `?`. Section 24 gives the rule for `?`. A nullable return type on a method that never returns null compiles.

<!-- example needless-null-checks: members
private Customer customer = new Customer();
-->
```csharp
public void renew(Customer customer, Plan plan)
{
    if (customer != null) { … }                     // compile error: customer is Customer, so it can never be null
    int price = plan.price ?? 0;                     // compile error: plan.price is int, so ?? never applies
}
public Customer? current() { return this.customer; } // compiles: a caller handles a null it never gets
```

## 15. Events

Declare an `event`, `emit` it when the thing happens, and name it in the `on` clause of each method that reacts.

An event says that something happened, such as an order being paid. `emit` raises it, and every listener for it runs. Nothing is wired by hand.

<!-- example event-declarations -->
```csharp
// app/OrderEvent.sharp
namespace App;

public interface OrderEvent { int orderId { get; } }                  // the type both events share
```

<!-- example event-declarations -->
```csharp
// app/OrderPaid.sharp
namespace App;

public event OrderPaid(int orderId, Money amount) : OrderEvent;       // declares the event type OrderPaid
```

<!-- example event-declarations -->
```csharp
// app/OrderRefunded.sharp
namespace App;

public event OrderRefunded(int orderId, Money amount) : OrderEvent;   // declares the event type OrderRefunded
```

<!-- example event-declarations -->
```csharp
// app/Order.sharp
namespace App;

public class Order
{
    public Order(public int id { get; }, public Money total { get; }) { }

    public async void markPaid()
    {
        …
        await emit new OrderPaid(this.id, this.total);                // runs every listener for OrderPaid
    }
}
```

<!-- example event-declarations -->
```csharp
// app/Receipts.sharp
namespace App;

public class Receipts
{
    public void deliver(OrderPaid e) on OrderPaid { … }               // listens to every OrderPaid
}
```

### Declaring and emitting events

Declare an event as `public event OrderPaid(int orderId, Money amount);` and raise it with `emit`.

**Declaring:** `event` declares an event type. `public event OrderPaid(int orderId, Money amount);` declares `OrderPaid`, a class whose parameters become get-only properties.

**A parameter takes any type,** a collection too. A list literal passed for a `Set` parameter becomes a `Set`, as it does for a method's parameter (section 12):

<!-- example event-set-parameter -->
```csharp
// app/OrderTagged.sharp
namespace App;

public event OrderTagged(int orderId, Set<string> tags);
```

<!-- example event-set-parameter: statements -->
```csharp
const tagged = new OrderTagged(1, ["vip", "new", "vip"]);
tagged.tags.count();                 // 2: the literal became a Set, which holds "vip" once
```

**An event is stored and read back as a class is.** `typeof(OrderPaid).encode(paid)` gives its stored form, with a key for each parameter, and `typeof(OrderPaid).parse(value)` builds the event from it again, or gives an `Err` that names each key the value lacks (section 10):

<!-- example event-stored-form: statements
public event OrderPaid(int orderId);
-->
```csharp
const stored = typeof(OrderPaid).encode(new OrderPaid(7));
const back = typeof(OrderPaid).parse(stored);        // Ok: an OrderPaid with orderId 7
const missing = typeof(OrderPaid).parse([:]);        // Err: orderId is missing
```

**No type nests.** Every type, events and interfaces included, is declared at file level in its own file (section 27). An interface that several events share, such as `OrderEvent`, is declared the same way. An event lives in the namespace of the code it describes:

<!-- example standalone-event -->
```csharp
// app/Imports/RowImported.sharp
namespace App.Imports;

public event RowImported(int row);
```

**Emitting:** `emit` raises an event. Any code may raise any event type. `emit` gives an `Async<void>` that runs the event's listeners, as a call of `Http` or `Database` gives one, since the emitting method can't know whether a listener elsewhere is `async`. So `emit` is always awaited, `await emit new OrderPaid(…);`, and a method that emits is `async`. An `emit` without `await` is the `async-not-awaited` error, whose fix writes the `await`:

<!-- example emit-forms: statements
public event OrderPaid(int orderId, Money amount);
Order order = new Order();
Money total = new Money(500, "USD");
-->
```csharp
await emit new OrderPaid(order.id, total);       // runs every listener for OrderPaid
```

**`new Order.Paid(…)` always calls `Order`'s named constructor `Paid`** (section 9.1). `.` in code is always member access, and a class can't share its full name with a namespace (section 23), so a type `App.Order.Paid` can't exist beside the class `App.Order`. The named constructor is the only reading.

### Plain PHP events

Write `extern event` for a plain PHP event class that PHP# code listens to.

**Plain PHP events:** `extern event` marks a plain PHP class, such as a Laravel event, as an event, so PHP# code can listen to it:

<!-- example extern-event -->
```csharp
// app/Stubs/Laravel.sharp
namespace App.Stubs;

import Illuminate.Queue.Events.JobFailed;

extern event JobFailed uses none;
```

**`extern event` states the class's effects after `uses`,** as every `extern` line does (section 29). `extern event JobFailed uses none;` declares an event that is pure. With effects after `uses`, a call into the event's class has the effects it names:

<!-- example extern-event-effects -->
```csharp
// app/Stubs/Laravel.sharp
namespace App.Stubs;

import Illuminate.Queue.Events.JobFailed;

extern event JobFailed uses Database;            // an event, and a call into JobFailed has the effect Database
```

### Listening with `on`

Write `on OrderPaid` after a method's parameters to run it on each such event, for as long as the app runs.

**Listening:** a trailing `on` clause after a method's parameters lists the events the method listens to, for as long as the app runs. The method takes zero parameters, or one parameter whose type every listed event shares. It takes no other parameter, and no parameter is implicit. PHP# creates a new object for every event and passes its constructor's services from the module of its namespace. A listener's class needs no binding. An `on` method may be `async`, so `public async void count(Hit hit) on Hit` awaits `Database` as any `async` method does, and a listener that isn't `async` is awaited as a call that completes at once.

<!-- example listeners
import Illuminate.Queue.Events.JobFailed;
public interface OrderEvent { int orderId { get; } }
public event OrderPaid(int orderId, Money amount) : OrderEvent;
public event OrderRefunded(int orderId, Money amount) : OrderEvent;
-->
```csharp
public class OrderNotices
{
    public void send(OrderEvent e) on OrderPaid, OrderRefunded { … }      // two events, read through the type they share
    public void refresh() on OrderPaid { … }                              // no parameter: the event's data is not needed
    public void audit(OrderEvent e) on OrderEvent { … }                   // every event that implements OrderEvent
    public void alert(JobFailed e) on JobFailed { … }                     // a plain PHP event marked with extern event
}
```

- **A listener on an interface hears every event that implements it.**
- **Every `on` is checked before the code runs.** A wrong event name, or a parameter type the listed events don't share, is a compile error:

<!-- example listener-errors: members
public event OrderPaid(int orderId, Money amount);
public event OrderRefunded(int orderId, Money amount);
-->
```csharp
public void send(OrderPaid e) on OrderPaid, OrderRefunded { … }         // compile error: OrderRefunded is not an OrderPaid
public void refresh() on OrderPayed { … }                               // compile error: there is no event OrderPayed
public void log(OrderPaid e, Logger logger) on OrderPaid { … }          // compile error: a listener takes only the event
```

**A generic event declares type parameters as a class does.** `emit new Saved<Order>(order)` raises a `Saved<Order>`, and an `on` clause names the type arguments it hears, as every type names them (section 11):

- **`on Saved<Order>` hears only a `Saved<Order>`,** never a `Saved<Invoice>`. `Events.on<Saved<Order>>` hears the same.
- **A bare `on Saved` is a compile error** that says to name the type arguments.
- **`on Saved<T>` with a type parameter is a compile error,** since a listener runs for one type its class names, so it names the type, as in `on Saved<Order>`, or listens on an interface the event implements.
- **A listener on an interface the event implements hears every `Saved<…>`.**

<!-- example generic-events -->
```csharp
// app/Saving/EntityEvent.sharp
namespace App.Saving;

public interface EntityEvent { }
```

<!-- example generic-events -->
```csharp
// app/Saving/Saved.sharp
namespace App.Saving;

import App.DatabaseEntity;

public event Saved<T : DatabaseEntity>(T entity) : EntityEvent;     // declares the generic event Saved
```

<!-- example generic-events -->
```csharp
// app/Saving/Invoice.sharp
namespace App.Saving;

import App.DatabaseEntity;

public class Invoice : DatabaseEntity
{
    public async void save() { await emit new Saved<Invoice>(this); }  // runs the listeners for Saved<Invoice> and for EntityEvent
}
```

<!-- example generic-events -->
```csharp
// app/Saving/Audit.sharp
namespace App.Saving;

import App.Order;

public class Audit
{
    public void deliver(Saved<Order> e) on Saved<Order> { … }       // hears a Saved<Order> only
    public void record(EntityEvent e) on EntityEvent { … }          // hears every Saved<…>
    public void any(Saved<Order> e) on Saved { … }                  // compile error: name Saved's type argument, as in Saved<Order>
}
```

<!-- example generic-events -->
```csharp
// app/Saving/Tracker.sharp
namespace App.Saving;

import App.DatabaseEntity;

public class Tracker<T : DatabaseEntity>
{
    public void heard(Saved<T> e) on Saved<T> { … }                 // compile error: name the type it hears, as in Saved<Order>
}
```

### Listening for a while

Call `Events.on<T>(…)` to listen for part of the app's run, and hold what it gives with `using`.

**Listening for a while:** `Events.on<RowImported>(e => …)` starts a listener and returns a handle, a `Listening`, which is `Disposable` (section 2). Its owner stops the listener by disposing it, as a `using` local does when its block ends. Its listener is an `async` lambda, and `dispatch` awaits it as it awaits an `on` method, so it runs to its end when the dispatcher calls it:

<!-- example scoped-listener: members
public class ProgressBar { public void advance() { } }
public class Importer { public void run(string path) { } }
-->
```csharp
import App.Imports.RowImported;

public class ImportScreen
{
    public ImportScreen(private ProgressBar progress, private Importer importer) { }

    public void import(string path)
    {
        using listening = Events.on<RowImported>(async e => this.progress.advance());   // stops when the method returns
        this.importer.run(path);
    }
}
```

**Effects:** `emit` has the effect `Events` (section 29), so a method that emits shows `Events` among its effects, and code without a body allows it with `uses Events`.

**Timing:** the default dispatcher, `ImmediateDispatcher`, awaits each listener in order, before `await emit` returns. `Dispatcher.dispatch` is `async`, and its listeners are a `List<Function<Async<void>(Any)>>`, so a dispatcher awaits each one it runs. An app replaces the dispatcher once at startup, to run listeners later, after a save, with retries, or not at all in tests. Inside a `Database.transaction`, `await emit` returns at once: the event reaches the dispatcher once the transaction commits, and never when it rolls back, and `transaction` awaits its listeners before it returns (section 29).

### Events that run later

Call `Jobs.enqueue(event)` to run an event's listeners in a worker, after your code has finished.

**Later:** `Jobs.enqueue(event)` runs an event's listeners in a worker, after the code that enqueues it has finished. It stores the event as a row of the table `sharp_jobs` in the app's own database. `Jobs.install(schema)` records it, and `sharp_scheduled`, in the `MigrationBuilder` of a migration, which `Migrations` writes with the statements of the database's own types. An app calls it from one of its migrations under `app/Migrations/`, which run with the migration role's rights, so `Jobs` runs no DDL and an app whose runtime database role has no `CREATE` right can use it. `enqueue` and `work` on a database without the tables throw `Jobs: the table sharp_jobs does not exist. Call Jobs.install(schema) from a migration in app/Migrations/.` Inside a `Database.transaction` the row commits or rolls back with the caller's work. An app maps the worker as a command, `Commands.add("jobs:work", "Runs queued and scheduled jobs until SIGTERM.", this.jobs.work)`. It takes each due row under a lock, so no two workers run one, runs the listeners of its event in a scope of its own (section 32), each on a new object, and deletes the row when they return. A listener that throws runs again after a delay that grows with each attempt, `attempt⁴ + 15 + random(0..30) × (attempt + 1)` seconds, and a job whose tenth attempt throws stays in the table as `failed`, with its error. `[Sharp.Jobs.AutomaticRetry(attempts: 10, delays: [])]` on an event's class, as Hangfire's `[AutomaticRetry]` on a job, sets that job's own runs, the first included, and the seconds before each retry in order, the last repeating once the list runs out: an empty list keeps the growing delay, and `attempts: 0` makes the first failure final. `[Sharp.Jobs.UniqueFor(seconds)]` on an event's class makes `enqueue` store nothing while a `queued` or `running` row of the same event and the same payload is younger than `seconds`, counted from the time the row is due. The check and the insert run in one transaction that holds a lock on the event and its payload until the outermost transaction ends, so two workers that enqueue one payload at once store one row, and `enqueue` returns the ID of the row it stored or found: PostgreSQL's `pg_advisory_xact_lock`, released at commit, MySQL's `GET_LOCK`, released after the commit, and SQLite's one write lock. An event with neither attribute keeps the ten attempts and the growing delay. The worker reads both once for each event class, with `attributeData<T>()`. On `SIGTERM` the worker finishes the job in hand and returns `ExitCode.success`. `enqueue` takes an event: any other value is the `invalid-event` compile error `emit` gives. It adds no syntax. PostgreSQL, MySQL and SQLite are supported. `Jobs.schedule(name, job, cron, zone)` declares a recurring job, as Hangfire's `RecurringJob` does: `Cron.parse` reads a five-field cron expression (minute, hour, day of month, month, day of week with 0 for Sunday, each `*`, a number, a range, or a list of those, with an optional step), and the worker enqueues the job once at each due time of the expression on the clocks of `zone`, UTC when it is null. A time a spring change skips is due at the change's instant, and a time an autumn change repeats is due once, at its earlier instant, unless the minute or the hour is a range, a list, a step or `*`, which is due at both. A worker that was away through several due times enqueues one job, and each due time is claimed by a row of the table `sharp_scheduled`, so any number of workers enqueue it once. A second schedule of one name throws `ArgumentException`, and `schedule` stores nothing, so an app calls it in `main`, before it maps `jobs:work`.

<!-- example enqueue-event: members
import Sharp.Jobs.Jobs;
public event OrderPaid(int orderId, Money amount);
-->
```csharp
public class Checkout
{
    public Checkout(private Jobs jobs) { }

    public async void paid(int orderId, Money amount)
    {
        await this.jobs.enqueue(new OrderPaid(orderId, amount));   // its listeners run in a worker
    }
}
```

<!-- example enqueue-errors: members
import Sharp.Jobs.Jobs;
public event OrderPaid(int orderId, Money amount);
-->
```csharp
public void paid(Jobs jobs, Money amount)
{
    jobs.enqueue(amount);                                   // compile error: enqueue takes an event, and Money is not one
}
```

<!-- example schedule-job -->
```csharp
// app/Module.sharp
namespace App;

import Sharp.Data.Database;
import Sharp.Data.SystemSqliteDatabase;
import Sharp.IO.Console;
import Sharp.Jobs.Jobs;
import Sharp.Random;
import Sharp.System.Environment;
import Sharp.Time.Clock;

module
{
    singleton Database(Environment environment) = new SystemSqliteDatabase(environment.require("DATABASE_PATH"));
    singleton Jobs(Database database, Clock clock, Console console, Random random) = new Jobs(database, clock, console, random);
}
```

<!-- example schedule-job -->
```csharp
// app/Reports/SendReport.sharp
namespace App.Reports;

public event SendReport();
```

<!-- example schedule-job -->
```csharp
// app/Console/ReportsCommands.sharp
namespace App.Console;

import App.Reports.SendReport;
import Sharp.IO.Console;
import Sharp.Jobs.Cron;
import Sharp.Jobs.Jobs;
import Sharp.System.Commands;
import Sharp.System.Environment;
import Sharp.System.ExitCode;
import Sharp.Time.TimeZone;

public class ReportsCommands
{
    public ReportsCommands(private Environment environment, private Console console, private Jobs jobs) { }

    public ExitCode main()
    {
        this.jobs.schedule("reports:nightly", new SendReport(), Cron.parse("30 2 * * *").unwrap(), TimeZone.parse("Europe/Berlin").unwrap());

        return new Commands(this.environment, this.console)
            .add("jobs:work", "Runs queued and scheduled jobs until SIGTERM.", this.jobs.work)
            .run();
    }
}
```

### The event dispatcher and PSR-14

Bind `Dispatcher` in the app's top module only when the app replaces how events reach listeners.

The app's top module binds `Dispatcher`, its binding serves every `emit`, and a binding of it in any other module of the app is a compile error. A test module still replaces it:

<!-- example one-dispatcher
namespace App;

import Sharp.Dispatcher;
import Sharp.ImmediateDispatcher;
-->
```csharp
// app/Module.sharp
module
{
    singleton Dispatcher = ImmediateDispatcher;   // compiles: the app's dispatcher, for every emit
}
```

<!-- example one-dispatcher
namespace App.Shop;

import Sharp.Dispatcher;
import Sharp.ImmediateDispatcher;
-->
```csharp
// app/Shop/Module.sharp
module
{
    singleton Dispatcher = ImmediateDispatcher;   // compile error: only app/Module.sharp, the top module, binds Dispatcher
}
```

**A plain PHP library's own events reach PHP# listeners through PSR-14.** PHP#'s `Sharp.Psr.ListenerProvider` offers every PHP# listener as a PSR-14 listener provider. One module binding gives it to a library whose dispatcher follows PSR-14, as any binding creates a service (section 32):

<!-- example psr-listeners -->
```csharp
// app/Module.sharp
namespace App;

import Psr.EventDispatcher.EventDispatcherInterface;
import Sharp.Psr.ListenerProvider;
import Acme.Events.EventDispatcher;

module
{
    singleton EventDispatcherInterface = new EventDispatcher(new ListenerProvider());   // compiles: the library's dispatcher runs every PHP# listener
}
```

- **Every event the library dispatches runs each `on` method and each listener `Events.on` started for it,** with nothing else written by hand. Each listener runs on a new object, as for `emit`, and the library's dispatcher decides when.
- **A library with a dispatcher of its own kind needs one adapter package,** and PHP# ships none for any framework.

## 16. Naming a value

Write `name: value` wherever a value is named: an argument, an initializer, a `with` or an attribute.

<!-- example guide-named-values: statements -->
```csharp
public struct Price
{
    public int amount { get; init; }
    public string currency { get; init; }
}

const price = new Price { amount: 500, currency: "USD" };
const cheaper = price with { amount: 400 };
```

Every place that names a value uses `name: value`:

- named arguments
- attribute arguments
- object initializers
- `with`

<!-- example naming-values: ignore an attribute with no declaration to attach to -->
```csharp
new Money { amount: 500, currency: "USD" }
price with { amount: 400 }
new Artifact.fromJson(json: raw)
[Field(label: "Name")]
```

When a variable has the same name as the property, the value can be left out:

<!-- example initializer-shorthand -->
```csharp
// app/Amount.sharp
namespace App;

public struct Amount
{
    public int value { get; init; }
    public string currency { get; init; }
}
```

<!-- example initializer-shorthand: statements
Account account = new Account();
-->
```csharp
const currency = account.currency;
Amount price = new Amount { value: 500, currency };     // short for currency: currency
```

**Any parameter can be named at a call,** including a call into plain PHP. An override keeps every parameter name of the method it overrides (section 22), so a name means the same parameter on every class.

**A named argument that matches no other parameter of plain PHP fills its `...` parameter under its name,** as PHP collects it, on a method, a static method, a constructor, a function and an attribute. The `...` parameter's element type checks each value, as it checks a positional one. A PHP# `...` parameter is a `List` (section 7), which has no names, and a function built into PHP takes its `...` values by position, so a named argument that matches no parameter there is a compile error. Plain PHP that passes names to a PHP# `...` parameter, an override's included, throws on entry, with "`Wrapper.wrap` takes `...attributes` by position, and was given `class:` and `id:`.", so no name or value is lost.

<!-- example named-variadics -->
```php
#[\Attribute(\Attribute::TARGET_ALL)]
final class Generic { public function __construct(string ...$types) {} }

final class Html
{
    public static function tag(string $name, string ...$attributes): string { return $name . ' ' . implode(',', array_keys($attributes)); }
}
```

<!-- example named-variadics -->
```csharp
// app/Stubs/Html.sharp
namespace App.Stubs;

import App.Html;

extern Html uses none;
```

<!-- example named-variadics -->
```csharp
// app/Catalog.sharp
namespace App;

[Generic(Item: typeof(DatabaseEntity))]                        // compiles: Generic(string ...$types) receives ["Item" => DatabaseEntity]
public class Catalog<TItem : DatabaseEntity>
{
    public string home() => Html.tag("a", href: "/home", title: "Home");   // compiles: tag(string $name, string ...$attributes) receives ["href" => "/home", "title" => "Home"]

    public static int sum(int ...values) => values.count();

    public int total() => Catalog<TItem>.sum(first: 1, second: 2);          // compile error: sum takes its ...values by position
}
```

<!-- example named-arguments: statements
Image image = new Image();
string url = "https://example.com/orders";
Map<string, string> payload = ["id": "1"];
-->
```csharp
import Illuminate.Support.Facades.Http;

image.resize(width: 800, height: 600);
Http.post(url, data: payload);           // plain PHP: Laravel's post(string $url, $data = [])
```

An object initializer runs after the constructor. It sets properties through their `set` or `init` accessors, so validation in those accessors runs. The checker requires every `required` property to be set.

## 17. Loops

Write `for (const item of items)` to loop, and `for (const [key, value] of map)` over a `Map`.

`for … of` loops over a collection or any `Iterable<T>` (section 12). The loop variable is declared with `const` or `let`, and each pass gets a fresh variable (section 3).

<!-- example for-of: statements
List<Line> lines = [new Line()];
Map<string, Plan> plans = ["pro": new Plan()];
-->
```csharp
for (const line of lines) { … }
for (const [key, plan] of plans) { … }           // each entry of a Map is a [key, value] tuple
for (const entry of plans) { … }                 // entry is a [string, Plan] tuple
for (const [i, line] of lines.entries()) { … }
```

<!-- example map-values: statements
Map<string, Plan> plans = ["pro": new Plan()];
-->
```csharp
for (const plan of plans.values()) { … }         // a Map's values
```

**A loop over a `Map` gives each entry as a `[key, value]` tuple, and `values()` gives the values.** The key arrives as the key type, as in `for (const [status, n] of counts)`, where `status` arrives as a `Status`. Writing the type stays allowed (section 12).

**A `const` loop variable can have its type written,** as in `for (const [Status status, int n] of counts)`. `let` with a written type is a parse error, because a typed local is written without `let` (section 2). A written `string` key over a `Map<string, TValue>` reads back as a `string`.

<!-- example typed-loop-variables: statements
Map<Status, int> counts = [Status.Paid: 1];
List<Line> lines = [new Line()];
-->
```csharp
for (const [Status status, int n] of counts) { … }   // compiles: counts is Map<Status, int>
for (const Line line of lines) { … }                 // compiles
for (let [Status status, int n] of counts) { … }     // parse error: let takes no written type
```

**A loop reads an `Iterable<T>` alone,** so a loop over any other value is a compile error that names its type. That holds for an object of a class that is no `Iterable` (section 12), where PHP would loop over its public properties:

<!-- example loop-over-object -->
```csharp
// app/Basket.sharp
namespace App;

public class Basket
{
    private List<string> items = ["tea"];

    public int count()
    {
        let n = 0;
        for (const item of this.items) { n += item.length(); }   // compiles: a List<string> is an Iterable<string>
        for (const item of this) { n += 1; }                     // compile error: Basket is no Iterable
        return n;
    }
}
```

`for (x in y)` is no PHP# syntax, so it is a parse error, as any form outside PHP# is (section 1).

These keep their C and PHP form:

- `while (…) { … }`
- `do { … } while (…);`
- `for (let i = 0; i < n; i++) { … }`

PHP's `foreach` is removed.

**A loop can take a name, as `orders: for (…)`, which only `break` and `continue` read.** `break orders;` leaves the loop named `orders` from a loop inside it, and `continue orders;` goes on with that loop's next pass. The name is optional, and a plain `break` or `continue` means the innermost loop. A loop name that no `break` or `continue` names is a compile error. So is a name a loop around it already has, and a `break` or `continue` that names no loop around it. A count after `break` or `continue`, as `break 2`, is a parse error, since the name says which loop it leaves.

<!-- example loop-names: statements
List<List<int>> orders = [[1, 2], [3, 0, 4], [5, -1, 6], [7, 99]];
let total = 0;
-->
```csharp
orders: for (const order of orders) {        // compiles: an optional loop name
    for (const line of order) {
        if (line == 0) { continue orders; }      // continues the outer loop
        if (line > 50) { break orders; }         // leaves the outer loop
        if (line < 0) { break; }                 // a plain break leaves the innermost loop
        total += line;
    }
}
total;                                           // 18
```

<!-- example loop-name-limits: statements
bool running = true;
-->
```csharp
unused: while (running) { running = false; }   // compile error: no break or continue names the loop unused
while (running) { break 2; }                   // parse error: break takes a loop's name, not a count
```

**`?? continue` in a loop's own condition skips to the loop's next check,** as `continue` does anywhere in the loop (section 14.4). The condition runs again, so the body runs only for a value that is not null, and `?? break` ends the loop at the first null instead. A source that stays null keeps the loop running, as `while (true) { continue; }` does.

<!-- example continue-in-condition: statements in Feed
private int calls = 0;
private bool? next() { this.calls += 1; return this.calls % 3 == 0 ? null : this.calls < 7; }
let passes = 0;
-->
```csharp
while (this.next() ?? continue) { passes += 1; }                // a null runs the condition again
do { passes += 1; } while (this.next() ?? continue);
for (let i = 0; this.next() ?? continue; i++) { passes += 1; }  // a null runs i++, then the condition
passes;                                                          // 5
```

**The body of every `if`, `else`, `while`, `do` and `for` is written in braces,** as PSR-12 requires of PHP. A body without braces is a compile error:

<!-- example braces: statements
bool done = false;
-->
```csharp
if (done) { return; }           // compiles
if (done) return;               // compile error: write the body in braces, as in { return; }
while (!done) done = true;      // compile error: write the body in braces, as in { done = true; }
```

## 18. Strings

Join strings with `+`, or write `${…}` inside backticks for any other value.

**Joining:** `+` joins strings. Joining a string with a number is a compile error, so `"1" + 1` cannot produce `"11"`. `+` in plain PHP files keeps its PHP meaning.

What `+` does is chosen from the operand types the checker sees. Two strings join, two numbers add, and an object with `operator +` (section 19) calls it.

<!-- example string-joining: statements
Order order = new Order();
-->
```csharp
const label = "Order " + order.number;
```

**Interpolation:** backtick templates with `${expr}` interpolate. They can span several lines, so they replace heredoc and nowdoc.

<!-- example templates: statements
Order order = new Order();
Contact contact = new Contact();
-->
```csharp
const label = `Order ${order.number} for ${contact.name}`;
const html = `
    <div class="order">${order.number}</div>
`;
```

A template's `${expr}` accepts `int`, `float`, `string`, `bool`, and any type that declares `string toString()`. A `bool` prints `true` or `false`, and any other type prints what its `toString()` returns. Every other type is a compile error, "A template shows `int`, `float`, `string`, `bool` or a type that declares `toString()`, and `Status` is none of them.", with the offending type's name in place of `Status`. A literal or narrowed type counts as its base type, so `1|2` is an `int`. A union of `int`, `float`, `string` and `bool`, such as `int|string`, is taken, and each value prints as its own type does. A nullable value such as `int?` is refused until it is checked (section 24), and the same error names `int?`.

<!-- example template-types: statements
int count = 3;
bool isPaid = true;
Status status = Status.Paid;
List<int> items = [1, 2];
Order order = new Order();
-->
```csharp
const a = `Total: ${count}`;   // int: "Total: 3"
const b = `Paid: ${isPaid}`;   // bool: "Paid: true"
const c = `Status: ${status}`; // compile error: Status declares no toString()
const d = `Items: ${items}`;   // compile error: List<int> declares no toString()
const e = `Order: ${order}`;   // compile error: Order declares no toString()
```

<!-- example template-to-string -->
```csharp
// app/Sku.sharp
namespace App;

public class Sku
{
    public Sku(public string code { get; }) { }
    public string toString() => this.code;
}
```

<!-- example template-to-string: statements -->
```csharp
const sku = new Sku("A-12");
const label = `Sku: ${sku}`;   // Sku declares toString(): "Sku: A-12"
```

A plain PHP file keeps PHP's own interpolation. It converts an object of a class that declares `toString()`, or takes it from an interface's default body (section 22), to the text a template shows, as `(string) $sku` and `"Sku: {$sku}"` do.

### `toString()`

Declare `toString()` on a class whose objects are shown as text.

**A plain PHP class's `__toString()` is its `toString()` in PHP# code,** its own or inherited, when it declares and inherits no `toString()`. A template shows it and `email.toString()` calls it, and both run PHP's `__toString()`. PHP# code never names `__toString`, and a plain PHP class with neither method stays a template's compile error:

<!-- example plain-to-string -->
```php
final class Email
{
    public function __construct(private string $address) {}

    public function __toString(): string { return $this->address; }
}

final class Row {}
```

<!-- example plain-to-string -->
```csharp
// app/Stubs/Email.sharp
namespace App.Stubs;

import App.Email;
import App.Row;

extern Email uses none;
extern Row uses none;
```

<!-- example plain-to-string: statements
Email email = new Email("ada@example.com");
Row row = new Row();
-->
```csharp
`To: ${email}`;                        // "To: ada@example.com"
email.toString();                      // "ada@example.com"
`Row: ${row}`;                         // compile error: Row declares neither toString() nor __toString()
```

**A `toString()` is always `string toString()`:** an instance method with no required parameter that returns `string`. A template and every conversion to text call it with no arguments, so any other `toString()` a type declares is a compile error that names the signature to write, "`Sku.toString()` returns `int`, and PHP# shows a value as text by the `string` its `toString()` returns.", and so is a template of a plain PHP class whose `toString()` is not that one.

**Plain strings:** `"…"` and `'…'` never interpolate, so braces and `$` inside them are literal.

### Text methods

Call a text method on the string, as `name.trim()` or `name.length()`, and never a PHP string function.

<!-- example guide-text -->
```csharp
public class Names
{
    public string initial(string name) => name.trim().substring(0, 1).capitalized();
}
```

**Text methods:** a `string` has text methods, from the standard library's extensions on `string` (section 23), so PHP# code never calls PHP's string functions (section 8). They work on characters, never bytes, so `length` counts characters and a case change reaches every letter. `substring`, `indexOf` and `lastIndexOf` count in characters, a search that finds nothing gives `null`, and a range or a start outside the text throws `ArgumentOutOfRangeException`. `trim`, `trimStart` and `trimEnd` remove whitespace, or each character of the text they are given, and `removePrefix` and `removeSuffix` remove their text once when the text starts or ends with it. `replace` replaces every match. `split` keeps the empty text after a trailing delimiter, and takes a `limit`: 0, its default, gives every part, and a positive limit gives at most that many, the last holding the rest. `lines` splits at `"\r\n"`, `"\n"` and `"\r"`. Empty text to replace and an empty delimiter match before each character and after the last. A negative limit, empty padding and a negative count each throw `ArgumentException`. `isEmpty()` and `isNotEmpty()` tell whether the text holds a character, as they tell whether a collection holds an element (section 12), so `"0"` is not empty:

<!-- example text-methods: statements -->
```csharp
"école".length();                         // 5
"".isEmpty();                             // true
"0".isNotEmpty();                         // true
"école".substring(1, 3);                  // "co"
"banana".indexOf("a", 2);                 // 3
"banana".indexOf("x");                    // null
"banana".lastIndexOf("a");                // 5
"/path/".removeSuffix("/");               // "/path"
"7".padStart(3, "0");                     // "007"
"école".capitalized();                    // "École"
"ab".repeat(3);                           // "ababab"
"a\nb".lines();                           // ["a", "b"]
"éa".characters();                        // ["é", "a"]
"éa".codePoints();                        // [233, 97]
"abc".substring(4);                       // throws ArgumentOutOfRangeException
"hello".contains("ell");                  // true
"hello".contains("xyz");                  // false
"ÉCOLE".lowercase();                      // "école"
"école".uppercase();                      // "ÉCOLE"
"hello".startsWith("he");                 // true
"hello".startsWith("lo");                 // false
"hello".endsWith("lo");                   // true
"hello".endsWith("he");                   // false
"banana".replace("a", "o");               // "bonono"
"ab".replace("", "-");                    // "-a-b-"
"a,b,".split(",");                        // ["a", "b", ""]
"a:b:c".split(":", 2);                    // ["a", "b:c"]
"a,b".split("");                          // ["", "a", ",", "b", ""]
"a:b".split(":", -1);                     // throws: "`split` takes a limit of 0 or more, and it is negative."
"hello".contains(1);                      // compile error: contains takes a string
str_contains("hello", "ell");             // compile error: no function str_contains exists
```

**Ignoring case:** `compareTo`, `equals`, `indexOf`, `lastIndexOf`, `contains`, `startsWith` and `endsWith` take `ignoreCase`, `false` by default. It compares each character folded by Unicode's simple case folding, so an index stays an index into the text. `titlecase()` capitalizes each word, `replace` takes a `limit` of how many matches it replaces, a code point's `toCharacter()` gives its character, a `List<int>`'s `toBytes()` gives `Bytes` of its values, and `normalized()` gives the text in a Unicode normalization form, `NormalizationForm.C` by default. `isLetter()`, `isDigit()`, `isLetterOrDigit()`, `isWhitespace()`, `isUppercase()` and `isLowercase()` are true when the text holds a character and each one is in the class. A code point that is no Unicode scalar value and a byte outside 0 to 255 throw `ArgumentException`, and a plain PHP value that becomes a `string` has each sequence that is not UTF-8 replaced by U+FFFD:

<!-- example text-case-and-classes: statements
import Sharp.Text.NormalizationForm;
string apple = "Apple";
string shout = "APPLE";
-->
```csharp
apple.equals(shout, ignoreCase: true);            // true
"Zebra".compareTo("apple", ignoreCase: true);     // 1
"Hello hello".lastIndexOf("HELLO", true);         // 6
"hello world".titlecase();                        // "Hello World"
"banana".replace("a", "o", 1);                    // "bonana"
0x1F600.toCharacter();                            // "😀"
[104, 105].toBytes().toText();                   // "hi"
"Ωmega".isLetter();                               // true
"".isLetter();                                    // false
"é".normalized(NormalizationForm.D).length();     // 2: "e" and a combining accent
0xD800.toCharacter();                             // throws ArgumentException
```

### Text and bytes

Keep text in a `string` and binary data in `Bytes`. `toBytes()` and `toText()` convert one to the other.

<!-- example guide-bytes -->
```csharp
public class Sizes
{
    public int bytes(string text) => text.toBytes().length();
}
```

**Text and bytes:** a `string` is text and always valid UTF-8. Binary data, as `Ip.toBinary` gives, and the bytes another system counts or signs are `Bytes`, a separate type. A plain PHP value that becomes a `string` has each byte sequence that is not UTF-8 replaced by U+FFFD, and one that becomes `Bytes` keeps every byte. `text.toBytes()` gives a string's UTF-8 bytes, and `bytes.toText()` reads bytes as UTF-8, replacing each sequence that is not UTF-8 by U+FFFD. `Bytes` has `length()`, `slice(start, end)`, which throws `ArgumentOutOfRangeException` for a range outside the bytes, `toList()`, which gives each byte as an `int` from 0 to 255, and `a + b`, which gives the bytes of `a` followed by those of `b` and is the one way to join two `Bytes`. A string literal is text too: one whose escapes write bytes that are no UTF-8 is a compile error that writes those bytes as `Bytes`, and `\u{E9}` writes a character's UTF-8 bytes:

<!-- example text-bytes: statements
import Sharp.Net.Ip;
-->
```csharp
"école".length();                          // 5
"école".toBytes().length();                // 6
"école".toBytes().toList();                // [195, 169, 99, 111, 108, 101]
"école".toBytes().slice(0, 2).toText();    // "é"
"école".toBytes().slice(0, 9);             // throws: "`slice` takes a range inside the bytes, and the range is outside it."
([1, 2].toBytes() + [3].toBytes()).toList();   // [1, 2, 3]
Ip.toBinary("192.168.0.1").toList();       // [192, 168, 0, 1]
Ip.toBinary("::1").length();               // 16
"\xB1\x31";                                // compile error: this literal's escapes are no UTF-8 text; bytes are [0xB1, 0x31].toBytes()
"caf\u{E9}".length();                      // 4
"--sku--".trim("-");                       // "sku"
"/path/".trimEnd("/");                     // "/path"
"xyx-a-xyx".trim("xy");                    // "-a-": each character of "xy", not the text "xy"
```

PHP's backtick shell execution is removed, and so is `shell_exec()`. A program runs through `Process.run(program, arguments)` (section 29), which takes its arguments as a list, so no shell reads them.

## 19. Equality, comparison and operators

Compare strings, numbers, enums, structs and collections with `==`. A class has `==` only when it or a parent declares `operator ==` with `hash()`.

<!-- example guide-equality -->
```csharp
public struct Square
{
    public Square(public int row { get; }, public int column { get; }) {}
}

public class Grid
{
    public bool same(Square first, Square second) => first == second;
}
```

**`==` exists only where the type has it:**

- **Strings, numbers, enums and class values** (section 25) compare by value with `==`, with no code.
- **A struct or a collection gets `==` with no code when every field or element has `==`,** and it compares each field or element with that one's own `==`. A struct with a field that has no `==` has no `==` either.
- **Any type may declare `operator ==` with `hash()`,** a struct as well as a class, and the declared one replaces the one a struct gets with no code.
- **A class** compares with `==` only if it or a parent declares `operator ==`. Otherwise `==` on it is a compile error.
- **A function has no `==`,** so `==` between two function values is a compile error.
- **A type parameter has `==` only through its bound:** `Equatable`, or a class or interface that declares or inherits `operator ==` (section 11).
- **An interface that extends `Equatable`** has `==`: two of its values are equal when they are the same type and that type's `==` holds, and every type that implements it must have `==`.
- **`Any?`** compared with `==` against a struct, enum, string, number or collection compares by value, and is false when the types differ.
- **`===`** is true only for the same object. It works on classes only, and cannot be overridden.
- **`Set`** hashes a struct, enum, string, number or collection by its value, and an object by its class's `hash()`. A struct that declares `hash()` is hashed by it.

<!-- example equatable-interface -->
```csharp
public interface Failure : Equatable { }
public enum Declined : Failure { case Card; case Fraud; }
public enum Lost : Failure { case Gone; }
public class Plain : Failure { }   // compile error: Plain implements Failure, which extends Equatable, so it needs ==: Plain declares no operator ==
```

<!-- example equatable-interface: statements -->
```csharp
Failure card = Declined.Card;
Failure fraud = Declined.Fraud;
Failure gone = Lost.Gone;
card == Declined.Card;               // true: the same case
card == fraud;                       // false: another case of the same enum
card == gone;                        // false: values of two types
```

**Two sets are `==` when they hold the same elements, in any order.** Two equal sets hash alike whatever their order, so a `Set` keys a `Map` and joins a `Set`. A literal takes its collection type from where it lands (section 12), so a list literal compared with a set is a set:

<!-- example set-equality: statements -->
```csharp
Set<int> a = [1, 2];
Set<int> b = [2, 1];
Set<int> c = [1, 2, 3];
a == b;                              // true: the same elements, in any order
a == c;                              // false
a == [2, 1];                         // true: the literal is a Set
a == [];                             // false: the empty Set holds no element
Map<Set<int>, string> names = [a: "pair"];
names[b] ?? "none";                  // "pair": b hashes as a does
```

**A union that holds a collection beside another type compares by the value it holds,** as each of its types compares:

<!-- example union-equality: statements -->
```csharp
Set<int>|int either = [2, 1];
Set<int> pair = [1, 2];
either == pair;                      // true: either holds a Set of the same elements
either == 1;                         // false: either holds a Set, not an int
pair == 1;                           // compile error: a Set never equals an int
```

### Operators

Declare an operator once on the type it compares or combines, and `hash()` beside `==`.

**Operators** are declared once on a type and inherited by its subclasses:

<!-- example operators -->
```csharp
// app/DatabaseEntity.sharp
namespace App;

public abstract class DatabaseEntity
{
    public int id { get; }
    public DatabaseEntity(int id) { this.id = id; }
    public static bool operator ==(DatabaseEntity a, DatabaseEntity b) => a.id == b.id;
    public int hash() => this.id;
}
```

<!-- example operators -->
```csharp
// app/Money.sharp
namespace App;

public class Money
{
    public static bool operator ==(Money a, Money b) { … }   // a and b are never null
    public int hash() { … }
    public static int operator <=>(Money a, Money b) { … }
    public static Money operator +(Money a, Money b) { … }
}
```

<!-- example operators: statements
public class Order : DatabaseEntity { public Order(int id) : super(id) { } }
Order order = new Order(1);
Order sameOrderLoadedAgain = new Order(1);
Cart cart = new Cart();
Cart otherCart = new Cart();
-->
```csharp
order == sameOrderLoadedAgain;   // Order inherits DatabaseEntity's ==, so this compares ids
cart == otherCart;               // compile error: Cart declares no ==
cart === cart;                   // true: the same object
```

A struct declares `==` the same way, and replaces the one it gets with no code:

<!-- example struct-equality -->
```csharp
// app/Email.sharp
namespace App;

public struct Email
{
    public string address { get; init; }
    public static bool operator ==(Email a, Email b) => a.address.trim() == b.address.trim();
    public int hash() { … }
}
```

<!-- example struct-equality: statements -->
```csharp
Email typed = new Email { address: "ada@example.com " };
Email stored = new Email { address: "ada@example.com" };
typed == stored;                 // true: Email's own == ignores the trailing space
const twice = (int x) => x * 2;
twice == twice;                  // compile error: a function has no ==
```

- **Overloadable operators:** `+ - * / % **`, unary `-`, `==` and `<=>`, and indexing through an indexer (section 6.6).
- **A class, a struct, an enum and an interface declare operators** by the same rules. An interface writes `static` alone, as it writes every member bare, and its operator applies to every implementer (section 22).
- **An operator is chosen from the types of both sides.** Of the operators the two types and their interfaces declare, the most specific one that takes both sides runs, whichever side comes first. Two that take both, where neither is more specific, are a compile error at the use. `sortedBy` orders as `<` on two of its keys does.
- **`!=`** is derived from `==`.
- **`< > <= >=` and sorting** are derived from `<=>`.
- **Strings compare byte by byte.** `<`, `>` and `sort` put `"10"` before `"9"` and capitals before lowercase, so `"10" < "9"` is true and `"Zebra" < "apple"` is true. The order agrees with `==`. `compareTo` gives -1, 0 or 1 in the same order, so `"b".compareTo("a")` is 1.
- **`==` and `hash()` go together:** declaring `==` without `hash()` is a compile error, because `Set` needs both.

**A class or a struct that declares `==` owes five laws, which the checker proves on every build** (section 28), each a law of the type that takes its values as parameters: `equalityIsReflexive` (`a == a`), `equalityIsSymmetric` (`(a == b) == (b == a)`), `equalityIsTransitive` (`a == b` and `b == c` give `a == c`), `hashFollowsEquality` (`a == b` gives `a.hash() == b.hash()`), and, when it declares `<=>` too, `orderingFollowsEquality` (`a == b` leaves neither `a < b` nor `b < a`). A struct with the `==` it gets with no code owes none. A law the type cannot keep is the error `law-unproven` on the type's name, and names the values that break it:

<!-- example owed-equality-laws -->
```csharp
// app/Point.sharp
namespace App;

public struct Point   // compile error: law hashFollowsEquality is not proven
{
    public Point(public int x { get; }, public int z { get; }) { }

    public static bool operator ==(Point a, Point b) => a.x == b.x;

    public int hash() => this.x + this.z;
}
```

```text
error[law-unproven]: law hashFollowsEquality is not proven
  still to show: a.x + a.z == b.x + b.z
  fails for: a = new Point(0, 0), b = new Point(0, 1)
```

An `==` or `hash()` that calls a method a subclass can override is refused through the same laws, since a subclass can break it: make the method non-virtual, or the class sealed.

### Ordering and nullable equality

Declare `<=>` on an enum before you order its cases.

An enum orders its cases only when it declares `<=>`:

<!-- example enum-operators -->
```csharp
public enum Size : int
{
    case Small = 1;
    case Large = 3;
    public static int operator <=>(Size a, Size b) => a.value <=> b.value;   // compiles: Size.Small < Size.Large is true
}
```

<!-- example enum-operators: statements -->
```csharp
Size.Small < Size.Large;                  // true
Size.Large <=> Size.Small;                // 1
Status.Active < Status.Paused;            // compile error: Status declares no <=>, so its cases have no order
```

Two interfaces that each declare an operator for a class make it pick one:

<!-- example operator-choice -->
```csharp
// app/Weighed.sharp
namespace App;

public interface Weighed
{
    int grams { get; }
    int hash();
    static bool operator ==(Weighed a, Weighed b) => a.grams == b.grams;
}
```

<!-- example operator-choice -->
```csharp
// app/Valued.sharp
namespace App;

public interface Valued
{
    int cents { get; }
    int hash();
    static bool operator ==(Valued a, Valued b) => a.cents == b.cents;
}
```

<!-- example operator-choice -->
```csharp
// app/Parcel.sharp
namespace App;

public class Parcel : Valued, Weighed
{
    public int cents { get; }
    public int grams { get; }
    public Parcel(int cents, int grams) { this.cents = cents; this.grams = grams; }
    public int hash() => this.grams;
}
```

<!-- example operator-choice: statements -->
```csharp
Parcel light = new Parcel(500, 100);
Parcel heavy = new Parcel(500, 900);
light == heavy;                         // compile error: Valued and Weighed each declare an == that takes two Parcels
Valued lightPrice = light;
lightPrice == heavy;                    // true: only Valued's == takes a Valued
Weighed lightWeight = light;
lightWeight == heavy;                   // false: only Weighed's == takes a Weighed
```

Declaring `public static bool operator ==(Parcel a, Parcel b)` in `Parcel` gives two `Parcel`s their own `==`, which is more specific than either interface's.

**`==` and `!=` on a nullable type are lifted.** Null equals only null. Two non-null values use the type's own `==`, including a declared `operator ==`, so an `operator ==` takes two non-null values and never sees a null. `x != null` is the normal null check, and it never runs user code. `x is null` and `x is not null` stay valid as ordinary patterns (section 21).

<!-- example lifted-equality: statements
Money total = new Money(500, "USD");
-->
```csharp
Money? price = null;
price == null;                   // true, without running Money's ==
price == Money.zero("USD");      // false, without running Money's ==
total == Money.zero("USD");      // false: total is a Money, so this runs Money's ==
if (price != null) { … }         // the normal null check
if (price is not null) { … }     // compiles: an ordinary pattern
```

### Bitwise operators and precedence

Write `|`, `&`, `^`, `~`, `<<` and `>>` on `int` only, and `||` and `&&` on `bool`.

<!-- example guide-bits -->
```csharp
public class Permissions
{
    public bool has(int permissions, int flag) => permissions & flag != 0;
}
```

**Bitwise operators** `|`, `&`, `^`, `~`, `<<` and `>>`, and their compound forms such as `|=`, take `int` only. Flags are ints joined with `|`:

<!-- example bitwise: statements
bool isAdmin = true;
bool isOwner = false;
int count = -1;
private int stored() => 0;
-->
```csharp
const canRead = 1;
const canWrite = 2;
const canDelete = 4;
let permissions = this.stored() | canRead | canWrite;               // compiles
permissions |= canDelete;                        // compiles
if (permissions & canWrite != 0) { … }           // compiles: means (permissions & canWrite) != 0
if ((permissions & canWrite) != 0) { … }         // compiles: the same meaning
if (permissions & canWrite) { … }                // compile error: int is not bool
const shown = isAdmin | isOwner;              // compile error: | takes int; write ||
const mask = 1 << count;                      // throws ArithmeticError when count is negative
```

- A condition is a `bool` (section 21), so `if (permissions & WRITE)` is a compile error.
- `|` between two `bool`s is a compile error that names `||`.
- A shift by a negative count throws `ArithmeticError`.
- The bitwise operators bind tighter than comparisons. PHP binds them looser, so there `permissions & WRITE != 0` reads as `permissions & (WRITE != 0)`.
- In a type, `|` and `&` keep their meaning as unions and bounds (sections 11 and 24).

**Precedence**, from the tightest to the loosest. Operators in one row bind equally.

| Operators | Grouping | Compared with PHP |
|---|---|---|
| `.`, `?.`, calls, indexing `[]`, `new`, `match` | left | PHP writes `->`, `?->` and `::` |
| `**` | right | same |
| unary `-`, `~`, `++`, `--`, casts `(int)`, `(float)`, `(string)` | right | same, with fewer casts (section 24) |
| `with` | left | PHP# only |
| `!` | right | same |
| `*`, `/`, `%` | left | same |
| `+`, `-` | left | `+` also joins strings. PHP's `.` binds looser, below `<<` and `>>` |
| `<<`, `>>` | left | same |
| `&` | left | **differs:** PHP binds `&` looser than every comparison |
| `^` | left | **differs:** as `&` |
| `\|` | left | **differs:** as `&` |
| `<`, `<=`, `>`, `>=`, `is`, `as` | none | **differs:** `is` binds looser than PHP's `instanceof`, with the comparisons. `as` is PHP# only |
| `==`, `!=`, `===`, `<=>` | none | same |
| `&&` | left | same |
| `\|\|` | left | same |
| `??` | right | same |
| `? :` | right | **differs:** PHP refuses nesting without parentheses (section 21) |
| `=`, `+=`, `-=`, `*=`, `/=`, `%=`, `**=`, `??=`, `&=`, `\|=`, `^=`, `<<=`, `>>=` | right | same, without `.=` |
| lambda `=>`, `throw` | right | the lambda is PHP#'s. `throw` is as in PHP 8 |

PHP's `and`, `xor` and `or` do not exist (section 21).

**Interface names** have no `I` prefix and no `Interface` suffix: `Comparable`, `Linkable`. `IComparable` and `ComparableInterface` are compile errors, as a name out of its case is (section 24).

## 20. Enums

Write an `enum` for a fixed set of cases, and keep its methods free of effects.

**An enum has no effects,** as a struct has none (section 10): its methods, `get` bodies and operators, a data case's included, reach no database, network, file, clock or event, so an `emit` in one is a compile error that names the member and the effect: "`Status.announce` has the effect `Events`, and an enum has no effects."

An enum can give each case a raw value:

<!-- example backed-enum -->
```csharp
public enum Retry : string
{
    case None = "none";
    case ExponentialDays = "days";
}
```

The header lists the backing type and the interfaces after `:`, as a class header does (section 22). A leading `int` or `string` is the backing type, and every name after it is an interface:

<!-- example enum-interfaces -->
```csharp
public enum Status : string, HasLabel
{
    case Active = "a";
}
```

An enum case can also carry data. This is a closed set, and every case is declared in one block:

<!-- example enum-data-cases
public class Example
{
    public PaymentResult decline()
    {
        …
    }
}
-->
```csharp
public enum PaymentResult
{
    case Paid(string transactionId);
    case Declined(string reason);
    case RequiresAction(string redirect);
}

return PaymentResult.Declined(reason: "card expired");
```

An enum has exactly one of two shapes:

- **Backed:** every case has a value, as in `case None = "none"`, and no case carries data.
- **Not backed:** any mix of plain cases and cases that carry data.

<!-- example enum-shapes -->
```csharp
public enum CheckoutState
{
    case Open;                                   // plain
    case Paying(string gateway);                 // carries data
    case Done(Order order);
}
```

A case with a value and a case with data in one enum is a compile error.

A machine (section 20.2) is the one enum whose cases may carry data and a value at once.

- **Each case is its own type,** so a method can take `PaymentResult.Paid` alone.
- **Two cases are `==`** when they are the same case and each field is `==`, as two structs are (section 19). A case with a field that has no `==` gives its enum no `==`. An enum that declares its own `==` compares its cases by it instead, as a struct does.
- **A not-backed enum may declare type parameters,** with bounds and without `in` or `out`, as `enum Lookup<T> { case Found(T value); case Missing; }`. A backed enum declares none.
- **A case of a generic enum** is the type `Lookup<int>.Found`. A case takes its type arguments as a static method call does (section 11), so `Lookup<int> lookup = Lookup.Missing;` and `Lookup<int>.Missing` both compile. A pattern names the bare case, as in `lookup is Lookup.Found(int value)`, and takes the type arguments of the value it tests.
- **A plain case of a generic enum is one object for each list of type arguments,** so `Lookup<int>.Missing` and `Lookup<string>.Missing` are two objects, as each list has its own static fields.
- **At runtime,** each case is a real class, so Reflection sees it.
- **The checker** rejects a `match` over the enum that misses a case.

**A field takes any type,** a collection too. A list literal passed for a `Set` field becomes a `Set`, so a case compares its sets by their elements:

<!-- example case-set-field: statements -->
```csharp
public enum Badge
{
    case Marked(Set<string> tags);
    case Blank;
}

Badge badge = Badge.Marked(["vip", "new"]);                                           // compiles: the literal becomes a Set
bool same = badge == Badge.Marked(["new", "vip"]);                                    // true: the same case with the same elements is ==
int count = match (badge) { Badge.Marked(Set<string> tags) => tags.count(), Badge.Blank => 0 };   // compiles
```

**A field is a member of its case, and a case has every member of its enum,** so a field named like a property or a method of its enum is a compile error that names both. One name means one member (section 4):

<!-- example case-field-names -->
```csharp
public enum Amount
{
    case None;
    case Some(int cents);                        // compile error: the field cents shares its name with the property Amount.cents

    public int cents => 0;
}
```

**Every case is a value of each interface its enum names,** so each case gives each property the interface states, by a field of that name or by a property of its enum, and the enum gives each method. A case that gives a property no value is a compile error that names the case and the interface's property:

<!-- example case-interface-members -->
```csharp
// app/Labelled.sharp
namespace App;

public interface Labelled
{
    string label { get; }
}
```

<!-- example case-interface-members -->
```csharp
// app/Note.sharp
namespace App;

public enum Note : Labelled
{
    case Untitled;                               // compile error: the case Note.Untitled does not give label, which Labelled states
    case Titled(string label);                   // compiles: its field gives label
}
```

### 20.1 Sealed interfaces

Write a `sealed interface` for a closed set of classes, all in its namespace, so `match` can cover each.

A `sealed interface` is a closed set of classes. Its implementers must sit in the same namespace, and so in the same folder. The checker gathers the set from that namespace, so there is no list to maintain.

<!-- example sealed-interfaces -->
```csharp
// app/Interaction.sharp
namespace App;

public sealed interface Interaction { … }
```

<!-- example sealed-interfaces -->
```csharp
// app/PopupInteraction.sharp
namespace App;

public class PopupInteraction : Interaction { … }      // same namespace: allowed
```

- **Outside the namespace,** implementing it is a compile error.
- **A `match` over it** lists its implementers and takes no `default` (section 21).
- **Adding an implementer** makes every `match` that does not handle it a compile error.

Use an enum when the cases are small data. Use a sealed interface when each case is a full class with its own methods.

### 20.2 Machines

Write a `machine` for a value whose allowed changes depend on the case it is in.

**A `machine` is a value that moves between cases, and it changes by its moves alone.** It declares its cases as an enum does, each with an optional value, and a case may hold a block of members. A move is a method that gives a case of the same machine: one in a case's block moves from that case, and one in the machine's body moves from each case that isn't `final`. An entry point is a static method of the machine that gives a case. Every other method is an ordinary member.

<!-- example machine -->
```csharp
// app/Shop/OrderStatus.sharp
namespace App.Shop;

public machine OrderStatus : string
{
    case Draft = "draft"
    {
        public OrderStatus.Paid pay(int cents)
        {
            if (cents <= 0) {
                throw new ArgumentException("A payment is positive.");
            }
            return OrderStatus.Paid(cents);
        }

        public OrderStatus.Cancelled cancel() => OrderStatus.Cancelled;
    }

    case Paid(int cents) = "paid"
    {
        public OrderStatus.Shipped ship() => OrderStatus.Shipped;
    }

    final case Shipped = "shipped";
    final case Cancelled = "cancelled";

    public static OrderStatus.Draft open() => OrderStatus.Draft;

    law paidIsPositive(OrderStatus.Paid paid) => paid.cents > 0;
}
```

<!-- example machine -->
```csharp
// app/Shop/Order.sharp
namespace App.Shop;

public class Order
{
    public Order(public int id { get; }) { }

    public OrderStatus status { get; private set; } = OrderStatus.open();
    public OrderStatus copied { get; set; } = OrderStatus.open();          // compile error: a machine property has a private set

    public bool pay(int cents)
    {
        if (this.status is OrderStatus.Draft draft) {
            this.status = draft.pay(cents);
            return true;
        }

        return false;
    }

    public void rush(int cents) { this.status = this.status.pay(cents); }   // compile error: a move is called on the case it moves from
    public void copy(Order o) { this.status = o.status; }                   // compile error: it changes only by a move of its own
    public void force() { this.status = OrderStatus.Paid(5); }              // compile error: only entry points and moves build a case
}
```

<!-- example machine -->
```csharp
// app/Shop/Invoice.sharp
namespace App.Shop;

public class Invoice
{
    public OrderStatus status { get; private set; } = OrderStatus.open();

    public bool pay(int cents)
    {
        if (this.status is not OrderStatus.Draft draft) {
            return false;
        }

        this.status = draft.pay(cents);
        return true;
    }
}
```

<!-- example machine -->
```csharp
// app/Shop/Run.sharp
namespace App.Shop;

public class Run
{
    public late OrderStatus status { get; private set; }

    public void open() { this.status = OrderStatus.open(); }
}
```

<!-- example machine -->
```csharp
// app/Shop/Line.sharp
namespace App.Shop;

public struct Line
{
    public OrderStatus status { get; init; } = OrderStatus.open();

    public static Line paid(Line line) => line.status is OrderStatus.Draft draft ? line with { status: draft.pay(5) } : line;   // compiles
    public static Line reset(Line line) => line with { status: OrderStatus.open() };                                              // compile error: it changes only by a move of its own
}
```

#### Machine rules

Declare a `machine` with a case per state, and write each move in the case it moves from. Only a move or an entry point builds a case.

<!-- example guide-machine -->
```csharp
public machine Voucher
{
    case Open
    {
        public Voucher.Paid pay() => Voucher.Paid();
    }

    final case Paid();

    public static Voucher.Open open() => Voucher.Open;
}
```

- **Only entry points, moves, `parse` and `Json.parse<T>` build a case.** A case with no fields is one object.
- **A move belongs to the case it moves from.** A move in a case's block is a member of that case's type alone, and a move in the machine's body is a member of every case that isn't `final`. A call of a move through the machine's type, or through a union that holds a case without the move, is a compile error that names the test to write first: "`pay` moves from `OrderStatus.Draft`, and `this.status` may be `Paid`, `Shipped` or `Cancelled`: test it first, as in `if (this.status is OrderStatus.Draft draft)`." So no program calls a move from a case that lacks it.
- **A property of a machine type has a `private set`,** starts at an entry point, and changes only by a move of the value it holds: `this.status = draft.pay(cents)`, where a type pattern bound `draft` from `this.status`, in an `is`, in an `is not` that leaves, or in a `match` arm. A promoted constructor parameter of a machine type is a compile error, since a caller could pass any case.
- **A `late` property of a machine type** takes no initial value. Its write of an entry point is accepted in any method of its class, and every other write is a move. A read before the first write throws, as for every `late` property.
- **A struct's property of a machine type is `{ get; init; }`,** starts at an entry point by its initial value or its constructor, and a `with` that sets it takes a move of the original's value: `line with { status: draft.pay(5) }`, where `draft` was bound from `line.status`.
- **The checker checks the graph.** Every case is reachable from an entry point. A case with no move out is `final`, and a `final` case has no move out. When a machine has `final` cases, every case reaches one. Each is a compile error that names the case: "The case `OrderStatus.Paid` has no move out, so it is `final`."
- **A law whose one parameter is a case of the machine is an invariant** (section 28): the checker proves it after every entry point and every move.
- **A backed machine whose cases hold no data, and that is not marked `[Tag]`, stores as its case's value,** as a backed enum does (section 10), so `Json.encode(account);   // {"id":7,"balance":"12.50","status":"active"}` writes the `status` machine as `"active"`, and `parse`, `Json.parse<T>` and `Query.parse<T>` read the case back from its value. A machine with a case that holds data stores as a family, marked `[Tag]`.
- **A machine marked `[Tag]` stores as a family does** (section 10): `Json.encode` writes a case under its value under the tag's key and its fields, and `parse` and `Json.parse<T>` read it back, refusing a name the machine has no case of and a field of the wrong type. A backed machine's values name its cases, so `[Key]` on a case of one is a compile error that names the value: "`OrderStatus.Paid` is named `paid` by its value, so it takes no `[Key]`." A machine with no backing names each case with `[Key]`, as a family names each variant. Each invariant of the case it reads runs as code, and one that fails throws a `ArgumentException` that names it: "OrderStatus.Paid breaks paidIsPositive."
- **A `match` over a machine lists every case and takes no `default`** (section 21).
- **Independent states are two machines on the holder,** and nested states are one machine of the flattened cases.

## 21. Pattern matching

Write `match` wherever you branch on a value. There is no `switch`.

`match` is the only branching construct on a value. `switch` is removed. `match` works both as an expression and, with block arms, as a statement. It compares strictly and never falls through.

<!-- example match-forms: statements
import Illuminate.Support.Facades.Log;
PaymentResult result = PaymentResult.Declined(reason: "card expired");
Order order = new Order();
private void deliver(Order order) { }
-->
```csharp
const message = match (result) {
    PaymentResult.Paid(string transactionId) when order.isTest => `Test payment ${transactionId}`,
    PaymentResult.Paid(string transactionId) => `Paid ${transactionId}`,
    PaymentResult.Declined d => `Declined: ${d.reason}`,
    PaymentResult.RequiresAction(string redirect) => `Continue at ${redirect}`,
};

match (result) {
    PaymentResult.Paid(string transactionId) => {
        this.deliver(order);
        Log.info(transactionId);
    },
    PaymentResult.Declined or PaymentResult.RequiresAction => {},
}
```

**Arms** are written `pattern => value,`, and a block arm is written `pattern => { … },`. Arms are tried from top to bottom. A `match` used as a statement takes block arms and expression arms.

**Covering every case:**

- **On an enum,** arms that handle every case need no `default`. A missed case is a compile error that names it.
- **On a sealed interface,** the same holds for its implementers (section 20.1).
- **On a union of classes,** such as `Twig|Leaf`, the same holds for its members: arms that name each member, or a class or interface each member extends or implements, need no `default`. A missed member is a compile error that names it. A `match` on a union of classes may still have a `default`.
- **A machine's cases** (section 20.2), as an enum's are: adding a case makes every `match` that misses it a compile error.
- **On a List,** arms that handle every list need no `default`. A list pattern without a rest handles lists of its number of items, and one with a rest every longer list too. Each element is covered by the same rules as a `match` on one value of the element type, so `[Circle c, ...]` and `[Square s, ...]` together handle every list of a sealed `Shape` with a first item. A typed rest must take any `List` of the element type, as `...List<Shape> rest` does. A missed list is a compile error that names it in plain words.
- **On a nullable enum, sealed interface, union of classes or List,** such as a `Status?`, a `(Twig|Leaf)?` or a `List<Money>?`, the arms handle `null` too.
- **On any other value,** `match` must have a `default` arm.
- **An arm with `when`** does not count toward covering a case.
- **A `match` on a project's enum or sealed interface lists its cases,** nullable or not, so a case added later is a compile error at each `match` that misses it. Cases that share an arm are joined with `or`, as in `Status.Pending or Status.Failed => {}`, and `default` there is a compile error that names the cases it stands for: "A `match` on `TransactionStatus` lists its cases; missing: `TransactionStatus.Failed` and `TransactionStatus.Canceled`." A `match` on a plain PHP enum, or on an enum of an installed package, keeps `default`, because its library can add cases in an upgrade, as one on an `int` or a `string` does.

<!-- example listed-cases -->
```csharp
// app/TransactionStatus.sharp
namespace App;

public enum TransactionStatus
{
    case Paid;
    case Pending;
    case Failed;
    case Canceled;
}
```

<!-- example listed-cases -->
```csharp
// app/Ledger.sharp
namespace App;

public class Ledger
{
    public static string state(TransactionStatus status) => match (status) {
        TransactionStatus.Paid => "paid",
        TransactionStatus.Pending or TransactionStatus.Failed or TransactionStatus.Canceled => "open",
    };

    public static string label(TransactionStatus status) => match (status) {
        TransactionStatus.Paid or TransactionStatus.Pending => "open",
        default => "closed",              // compile error: A `match` on `TransactionStatus` lists its cases; missing: `TransactionStatus.Failed` and `TransactionStatus.Canceled`.
    };
}
```

<!-- example match-coverage: statements
Status status = Status.Active;
int n = 3;
-->
```csharp
string label = match (status) {
    Status.Active => "on",
    Status.Paused => "paused",         // compile error: This `match` misses `Status.Closed`.
};
string size = match (n) {
    < 10 => "small",                   // compile error: a match on an int needs a default arm
};
```

<!-- example match-list-coverage -->
```csharp
// app/Shared/Money.sharp
namespace App.Shared;

public class Money
{
    public Money(public int amount { get; }, public string currency { get; }) { }

    public static int total(List<Money> items) => match (items) {
        [] => 0,
        [Money first, ...List<Money> rest] => first.amount + Money.total(rest),
    };                                 // compiles: every length is handled

    public static string label(List<Money> items) => match (items) {
        [] => "empty",
        [Money only] => "one",         // compile error: This `match` misses lists of 2 or more items.
    };
}
```

<!-- example match-list-sealed -->
```csharp
// app/Drawing/Shape.sharp
namespace App.Drawing;

public sealed interface Shape { }
```

<!-- example match-list-sealed -->
```csharp
// app/Drawing/Circle.sharp
namespace App.Drawing;

public class Circle : Shape { }
```

<!-- example match-list-sealed -->
```csharp
// app/Drawing/Square.sharp
namespace App.Drawing;

public class Square : Shape { }
```

<!-- example match-list-sealed -->
```csharp
// app/Drawing/Drawing.sharp
namespace App.Drawing;

public class Drawing
{
    public static int corners(List<Shape> shapes) => match (shapes) {
        [] => 0,
        [Circle c, ...List<Shape> rest] => Drawing.corners(rest),
        [Square s, ...List<Shape> rest] => 4 + Drawing.corners(rest),
    };                                 // compiles: every first item is handled

    public static int circles(List<Shape> shapes) => match (shapes) {
        [] => 0,
        [Circle c, ...List<Shape> rest] => 1 + Drawing.circles(rest), // compile error: This `match` misses lists whose first item is a `Square`.
    };
}
```

### Patterns

Write each `match` arm as a pattern: a value, a type, a list or property shape, joined with `when` for a test.

**Patterns:**

| Pattern | Example |
|---|---|
| constant | `200 =>`, `Status.Paid =>` |
| comparison | `< 1000 =>`, `>= 1000 and < 10000 =>` |
| case unpacked by position | `PaymentResult.Paid(string transactionId) =>` |
| whole case, named | `PaymentResult.Paid p =>` |
| properties | `{ status: 200, body: string body } =>` |
| list | `[] =>`, `[Line only] =>`, `[Line first, ...List<Line> rest] =>`, `[...List<Line> before, Line last] =>`, `[Line first, ..., Line last] =>` |

- **A pattern takes types and constants only,** such as `Circle`, `200` or `Status.Paid`. A local's value is compared in `when`.
- **A list pattern has at most one rest,** anywhere among its elements. `...List<Line> rest` takes the elements the other patterns leave, and a bare `...` skips them. A second rest is a compile error.
- **A pattern creates a variable** only through a typed declaration, such as `string transactionId`.
- **`and`, `or` and `not`** combine patterns. They exist only inside patterns.
- **`when` adds a condition** to an arm. The condition is an ordinary expression.

<!-- example bare-name-patterns: statements
Any? value = 10;
-->
```csharp
const limit = 10;
const label = match (value) {          // value is Any?
    int n when n == limit => "at the limit",   // compares value with the local limit's value, 10, in when
    Circle => "a circle",                      // a bare name in a pattern is a type
    default => "other",
};
```

<!-- example pattern-locals: statements
Any? value = 10;
-->
```csharp
const limit = 10;
const label = match (value) {
    limit => "at the limit",                   // compile error: limit is a local; compare its value in when
    default => "other",
};
```

**A property pattern matches only the properties it lists.** It can nest, and it can test the type at the same time:

<!-- example property-patterns: statements
Response response = new Response();
Any? payment = new Paid();
-->
```csharp
if (response is { status: 200 }) { … }                          // ignores headers, body and the rest
if (response is { status: 200, body: { type: string } }) { … }   // nests into a property that is itself an object
if (payment is Paid { amount: > 1000 } big) { … }               // tests the type and one property, and binds big
```

### `is` and `as`

Write `value is T` to test a type, and `value as T` to get it or `null`.

**`is` and `as`:**

<!-- example is-and-as: statements alone 3-4
PaymentResult result = PaymentResult.Declined(reason: "card expired");
-->
```csharp
if (result is PaymentResult.Paid p) { … }
if (result is PaymentResult.Paid(string transactionId)) { … }
const paid = result as PaymentResult.Paid;                    // PaymentResult.Paid?, null if it is not one
const paid = result as PaymentResult.Paid ?? throw new NotPaid(result);
```

- **`is`** tests a value against any pattern, and creates the pattern's variables when it matches.
- **Narrowing:** after `is`, with a name or without one, a local variable or parameter counts as the tested type for the rest of the block, and after a branch that leaves when the test holds, as the types the test did not match. Assigning to it inside the block ends the narrowing. A local or parameter that a lambda assigns is never narrowed, because the lambda may run between the test and the use. A lambda keeps the narrowing of a local it reads only when no assignment can run after the lambda is created. A property never narrows, a stored one included, because each read may give another value. To use the tested value of a property, or of such a local, bind it to a name, as in `is int t`.

<!-- example narrowing: statements
Any? entity = new Page();
private void render(string key) { }
-->
```csharp
if (entity is HasDesign) {
    this.render(entity.designKey());  // entity counts as HasDesign here
}
```

<!-- example property-narrowing: statements
Tab order = new Tab();
private void save() { }
-->
```csharp
if (order.total is int) { let next = order.total + 1; }              // compile error: a property never narrows
if (order.total is int t) { this.save(); let next = t + 1; }         // compiles: t holds the value that was tested
```

- **A variable that `is` creates exists only where the test held:** inside the `if` for `is`, and after an `if` whose block always exits for `is not`. A block always exits when every path through it ends in `return`, `throw`, `break` or `continue`.

<!-- example pattern-scope: statements
Any? shape = new Circle();
float area = 0.0;
-->
```csharp
if (shape is Circle circle) {
    area += circle.radius;             // compiles: here shape is a Circle
}
circle.radius;                         // compile error: `circle` exists only where `shape is Circle circle` is true
```

<!-- example is-not-scope: members
private Map<string, int> prices = [:];
private Receipt charge(int orderId, int price) => new Receipt();
-->
```csharp
public Receipt checkout(Map<string, int|string> payload, string field, string plan)
{
    if (payload[field] is not int orderId) { throw new BadPayload(field); }
    if (this.prices[plan] is not int price) { return Receipt.unknownPlan(plan); }
    return this.charge(orderId, price);                     // orderId and price are both known here
}
```

- **A negative test is written `is not`.** `is` binds with the comparisons (section 19), so `!entity is HasDesign` reads as `(!entity) is HasDesign`. That is a compile error, because `!` takes a `bool`.

<!-- example negative-tests: statements
Any? entity = new Page();
-->
```csharp
if (entity is not HasDesign) { … }       // compiles
if (!entity is HasDesign) { … }          // compile error: write entity is not HasDesign
```

- **In a pattern, `not` binds tighter than `or` and `and`,** in `is` and in `match` arms alike, so `not Paid or Refunded` reads `(not Paid) or Refunded`, and parentheses put `not` over the whole `or`.

<!-- example not-or-parentheses: statements
Payment result = new Paid();
int? code = 7;
-->
```csharp
if (result is not Paid or Refunded) { … }      // compile error: (not Paid) or Refunded, so `or Refunded` adds no case
if (result is not (Paid or Refunded)) { … }    // compiles: neither Paid nor Refunded
if (code is not null and not 0) { … }          // compiles: (not null) and (not 0)
```

- **`as`** converts a value to a type, or gives null.
- **`as` to a collection type checks every element,** wherever the value came from, and gives null if any element is wrong. So `as List<string> ?? throw …` throws on a wrong element.
- **`x is int?` matches an `int` or null.**
- **A pattern that can never match is a compile error.**

<!-- example impossible-patterns: statements
Any? x = 1;
private Circle next() => new Circle();
-->
```csharp
if (x is int?) { … }                   // compiles: an int or null
Circle circle = this.next();
if (circle is Square) { … }            // compile error: This pattern never matches the value it tests.
```

**A check knows a value from three facts alone:** its declared type, a literal written in the expression, and the narrowing of this section. A named constant, a local and a computed value read as their declared or widened type, so `let n = 5;` then `if (n > 3)` compiles, as `Billing.TRIAL_DAYS > 7 ? 3 : 1` does, and `if (true)` is a compile error. A law may state what always holds, since its proof judges it, so only a test that can never match is an error there.

<!-- example decided-tests: members
public const int TRIAL_DAYS = 14;
-->
```csharp
public int grace()
{
    let days = 5;
    if (true) { days += 1; }                                   // compile error: a written literal decides the test
    if (days > 3) { days = Example.TRIAL_DAYS > 7 ? 3 : 1; }    // compiles: a local and a constant are read by their type
    return days;
}
```

### Testing function and generic types

Test a generic or a function type with `is`, `as` or `match`, type arguments included.

**Every type answers `is`, `as` and `match` the same way, function types included.** `value is Function<int(int)>` tests the function's parameter and result types while the code runs, as `value is List<int>` tests the list's elements. A test whose type the value's source never declares is a compile error that says the type is unknown, such as a function-type test on a `Closure` that a plain PHP library returns with no parameter or result types:

<!-- example type-tests -->
```php
class Legacy
{
    public static function doubler(): \Closure { return fn($x) => (int) $x * 2; }
}
```

<!-- example type-tests -->
```csharp
// app/Stubs/Legacy.sharp
namespace App.Stubs;

import App.Legacy;

extern Legacy uses none;
```

<!-- example type-tests: statements -->
```csharp
Any? doubled = (int x) => x * 2;
doubled is Function<int(int)>;               // true
doubled is Function<string(string)>;         // false: the parameter and result types differ
Legacy.doubler() is Function<int(int)>;      // compile error: the type of Legacy.doubler()'s function is unknown
```

**`Async<T>` is within a type only when that type holds an `Async` (an `Async<U>` with `T` within `U`, or a union holding one) or is a type parameter.** A function result follows the same clause.

**A plain PHP parameter whose native type is `callable` or `Closure` and states no signature takes any function value,** whatever its parameters and its result, so `Template.each(visit)` compiles for a `visit` of none, two or three parameters, a method such as `this.visit` and a lambda.

**A call of a function whose type is unknown is a compile error** that names the `extern` line that states its type. A function plain PHP gives has no PHP# type, so its effects are unknown even when its docblock states its parameters and its result (section 29): `Legacy.doubler()(2)` is refused until `extern Function<int(int) uses none> Legacy.doubler() uses none;` states what `Legacy.doubler` gives, and then it compiles, checked as a call of any function value is. A function a plain PHP property holds is a member of the class that declares the property, so its call has the effects of that class's `extern` line.

<!-- example unknown-function-calls -->
```php
class Legacy
{
    public static function doubler(): \Closure { return fn($x) => (int) $x * 2; }
    public static function tripler(): \Closure { return fn($x) => (int) $x * 3; }
}
```

<!-- example unknown-function-calls -->
```csharp
// app/Stubs/Legacy.sharp
namespace App.Stubs;

import App.Legacy;

extern Legacy uses none;
extern Function<int(int) uses none> Legacy.doubler() uses none;
```

<!-- example unknown-function-calls -->
```csharp
// app/Report.sharp
namespace App;

public class Report
{
    public int doubled() => Legacy.doubler()(2);   // compiles: the line states the function's type
    public int tripled() => Legacy.tripler()(2);   // compile error: the type of Legacy.tripler()'s function is unknown
}
```

**A plain PHP closure's type is its declared PHP signature,** as a plain PHP property's type is its declared one (section 25). A parameter it declares no type for takes anything, and a result it declares no type for is `Any?`, so `fn () => new Order()` is a `Function<Any?()>`, never a `Function<Order?()>`. Its type lists no effects, so it fits every `uses`, as the checker takes a plain PHP callable:

<!-- example plain-closure-type-tests -->
```php
class Orders
{
    public static function typed(): \Closure { return static fn (int $id): ?Order => new Order(); }
    public static function untyped(): \Closure { return static fn ($id) => new Order(); }
}
```

<!-- example plain-closure-type-tests -->
```csharp
// app/Stubs/Orders.sharp
namespace App.Stubs;

import App.Orders;

extern Orders uses none;
```

<!-- example plain-closure-type-tests: statements -->
```csharp
import Sharp.Data.Database;

Any? typed = Orders.typed();
Any? untyped = Orders.untyped();
typed is Function<Order?(int)>;                // true: the types it declares
typed is Function<Order?(int) uses Database>;  // true: it lists no effects
typed is Function<Order?(string)>;             // false: it takes an int
untyped is Function<Order?(int)>;              // false: its result is Any?
untyped is Function<Any?(string)>;             // true: a parameter with no type takes anything
```

### Testing tuples, intersections and classes

Test a tuple or a list shape with a `[…]` pattern.

**A tuple type tests the number of elements and each element's type,** as `List<int>` tests each element. A pattern that starts with `[` is a list pattern, which tests the same, so a tuple type is written in `as` and as a member of a union:

<!-- example tuple-tests: statements -->
```csharp
Any? pair = [1, "a"];
Any? triple = [1, "a", 2];
Any? swapped = ["a", 1];
pair as [int, string];                       // [1, "a"]
triple as [int, string];                     // null: three elements
swapped as [int, string];                    // null: the element types differ
pair is int|[int, string];                   // true
```

**An intersection type tests every type it joins** (section 24), and the name a pattern gives holds the value as the whole intersection:

<!-- example intersection-tests: statements
public class SharedOrder : Order, Shareable { public SharedOrder(int id = 1) : super(id) { } }
-->
```csharp
Any? shared = new SharedOrder();
Any? plain = new Order();
shared is Order & Shareable;                 // true
plain is Order & Shareable;                  // false: an Order that is not Shareable
shared is Order & Shareable both ? both.total : 0;   // 500
plain as Order & Shareable;                  // null
```

**`Class<T>` tests that a value is a class value of `T` or of a class that extends or implements `T`.** A string that holds a class's full name, as `"App.RushOrder"`, is that class's class value, so it passes too. A string that names no class never passes, not even `Class<Object>`:

<!-- example class-value-tests: statements -->
```csharp
Any? rush = typeof(RushOrder);
Any? customer = typeof(Customer);
Any? named = "App.RushOrder";
Any? text = "rush";
rush is Class<Order>;                        // true: RushOrder extends Order
customer is Class<Order>;                    // false
named is Class<Order>;                       // true: the string names RushOrder
text is Class<Order>;                        // false: no class is named rush
text is Class<Object>;                       // false
(rush as Class<Order>) == typeof(RushOrder); // true
```

### Booleans and conditions

Give every condition a `bool`, as `items.count() > 0`. Write `&&`, `||` and `!`, never `and` or `or`.

<!-- example guide-conditions -->
```csharp
public class Queue
{
    public bool busy(List<int> jobs, bool open) => open && jobs.count() > 0;
}
```

**Boolean operators:** `&&`, `||` and `!` exist only in expressions. PHP's `and`, `or` and `xor` operators are removed, so `=` can no longer bind before `and`.

**Conditions are `bool`.** `if`, `while`, `do … while`, `for`, `? :`, `&&`, `||`, `!` and `match`'s `when` take a `bool`. Any other type is a compile error, so PHP's truthiness never applies:

<!-- example bool-conditions: statements
List<int> items = [1];
-->
```csharp
if (items.count()) { … }        // compile error: int is not bool
if (items.count() > 0) { … }
```

**The ternary** `c ? a : b` gives `a` when `c` is true, and `b` otherwise.

- PHP's two-operand `a ?: b` does not exist. `??` covers null (section 14.4).
- `a ? b : c ? d : e` means `a ? b : (c ? d : e)`.

## 22. Inheritance

Write the base class first and then the interfaces after `:`.

The class header lists the base class first, then the interfaces, after `:`. A class or an interface that inherits from itself, through its own header or a chain of headers, is a compile error that names the chain.

<!-- example class-header -->
```csharp
// app/Named.sharp
namespace App;

public interface Named
{
    string name();
}
```

<!-- example class-header -->
```csharp
// app/Shape.sharp
namespace App;

public class Shape
{
    public virtual string name() => "shape";
}
```

<!-- example class-header: alone -->
```csharp
// app/Circle.sharp
namespace App;

public class Circle : Named, Shape        // compile error: `Shape` is the base class, so it comes first: `Circle : Shape, Named`
public class Circle : Shape, Named        // compiles
{
    public override string name() => super.name() + " circle";
}
```

<!-- example class-header -->
```csharp
// app/Label.sharp
namespace App;

public class Label : Named                // no base class: compiles, unchanged
{
    public string name() => "label";
}
```

<!-- example inheritance-cycle -->
```csharp
public class Folder : Shortcut { }   // compile error: Folder inherits from itself: Folder → Shortcut → Folder
public class Shortcut : Folder { }   // compile error: Shortcut inherits from itself: Shortcut → Folder → Shortcut
```

### `virtual` and `override`

Mark a method `virtual` or `abstract` to let a subclass replace it, and write `override` on the replacement.

**Methods of a PHP# class are closed unless the class opens them** with `virtual`, or by declaring them `abstract`. A subclass replaces a method only with a required `override`:

<!-- example virtual-methods -->
```csharp
// app/DatabaseEntity.sharp
namespace App;

public abstract class DatabaseEntity
{
    public virtual string label() { … }      // subclasses may replace it
    public void save() { … }                 // nobody may replace it
}
```

<!-- example virtual-methods -->
```csharp
// app/Page.sharp
namespace App;

public class Page : DatabaseEntity
{
    public override string label() { … }
}
```

**Methods of a plain PHP class are open unless PHP marks them `final`.** PHP has no `virtual`, so PHP's own rule decides. Replacing one still needs `override`:

<!-- example plain-php-overrides -->
```php
abstract class Report
{
    abstract protected function render(): string;
    public function title(): string { return 'Report'; }
    final public function id(): string { … }
}
```

<!-- example plain-php-overrides: alone 4-5 -->
```csharp
public class SalesReport : Report
{
    protected override string render() { … }          // compiles
    public override string title() => "Sales";         // compiles: title is not final in PHP
    public string title() => "Sales";                  // compile error: replaces Report.title, write override
    public override string id() { … }                  // compile error: id is final in Report
}
```

These are compile errors, whether the parent is PHP# or plain PHP:

- a missing `override`
- `override` when the parent has no such method
- overriding a PHP# method that is not `virtual` or `abstract`, in PHP# or in a plain PHP class: the checker refuses every replacement written in the project, and a subclass a library generates while the app runs may replace the method, though its objects are built only through the PHP# constructor (section 9), so no test double that skips it exists
- overriding a plain PHP method marked `final`
- an override that renames a parameter of the method it overrides. The error names both names.

<!-- example override-parameter-names -->
```csharp
// app/Image.sharp
namespace App;

public class Image
{
    public virtual void resize(int width, int height) { … }
}
```

<!-- example override-parameter-names -->
```csharp
// app/Thumbnail.sharp
namespace App;

public class Thumbnail : Image
{
    public override void resize(int w, int h) { … }   // compile error: w renames width, h renames height
}
```

**Classes are open** unless marked `final`. `final override` stops an override chain at that class.

**`super`** calls the parent's version:

<!-- example super-calls
public class Page : DatabaseEntity
{
    …
}
-->
```csharp
public override string label() => super.label() + " (page)";
```

### Interface default bodies

Write a method or a computed property with a body in an interface to give each class that implements it that body.

<!-- example guide-default-body -->
```csharp
public interface Named
{
    string name { get; }

    string title() => `The ${this.name}`;
}

public class Bakery : Named
{
    public string name { get; } = "bakery";
}
```

**An interface can give a method or a computed property a default body.** PHP# declares no traits:

<!-- example interface-defaults -->
```csharp
// app/HasDesign.sharp
namespace App;

public interface HasDesign
{
    List<string> claims { get; }                            // abstract: each class declares its storage
    string designColumn { get; }                            // abstract
    string designKey() => `design:${this.designColumn}`;    // compiles: a default body
    string designLabel => `${this.designColumn} design`;    // compiles: a computed property's default body
    string designId() => `design:${this.id}`;               // compile error: a default body sees only HasDesign's members, and id is not one
}
```

<!-- example interface-defaults -->
```csharp
// app/Page.sharp
namespace App;

public class Page : DatabaseEntity, HasDesign
{
    public List<string> claims { get; set; } = [];          // the storage lives in the class that owns it
    public string designColumn => "design";
}
```

<!-- example interface-defaults: statements
Page page = new Page();
-->
```csharp
page.designKey();                                           // "design:design", from the default body
page.designLabel;                                           // "design design", from the default body
```

- A default body sees only the interface's own members.
- Every field is declared in the class that owns it. An interface holds no fields.
- A computed property's default body runs on each read, so it takes no `static` and no `lazy`. An enum declares no stored property; a computed property is allowed, static or not, and an enum takes an interface's computed default as a class does. Every enum already has `name`, and a backed enum `value`, so no computed property takes either name.
- A PHP# interface with default bodies compiles to a PHP interface plus a PHP trait named `<Interface>\Defaults` that holds the default bodies. A plain PHP class that implements it must also `use` that trait to get the defaults. PHP# code never names the trait, so section 23's rule that a class cannot share its full name with a namespace does not apply to it.

**An interface property states `get` or `init`, never `set`,** since an interface's members are public and a `set` reaches its own namespace at most (section 6.1). `string name { get; }` lets each class give it any `set` of its own, and `string kind { get; init; }` states `init`. A class or a struct gives it with `init`, and an event gives it through its parameter, which `new` sets once. Code sets it only while its object is created, and reads it through the interface. Any other accessor list an interface property states gets what that list gets on a class property:

<!-- example interface-init -->
```csharp
// app/Tagged.sharp
namespace App;

public interface Tagged
{
    string kind { get; init; }                              // compiles
    string title { get; set; }                              // compile error: an interface property states get or init
    string note { get; set; init; }                         // compile error: a property is written by set or by init, not both
}
```

<!-- example interface-init -->
```csharp
// app/Badge.sharp
namespace App;

public class Badge : Tagged
{
    public string kind { get; init; } = "plain";            // compiles: Tagged states kind with init, and { get; set; } is a compile error
    public string title { get; set; } = "";
    public string note { get; set; } = "";
}
```

<!-- example interface-init: statements -->
```csharp
Tagged tagged = new Badge { kind: "sale" };
tagged.kind;                                                // "sale"
tagged.kind = "new";                                        // compile error: kind is set only while its object is created
```

**A class has one method per name, whatever it inherits** (section 7). When two places give a class a body for the same method, the class writes the method itself. The places are two interfaces' default bodies, a default body and a plain PHP trait, two header traits, or a default body and the base class. Until the class writes it, the class is a compile error that names both places. Inside its own methods, the class runs one interface's default body with `super<Interface>`:

<!-- example one-body-per-method -->
```csharp
// app/ShowsLabel.sharp
namespace App;

public interface ShowsLabel
{
    string label() => "label";
}
```

<!-- example one-body-per-method -->
```csharp
// app/ShowsTitle.sharp
namespace App;

public interface ShowsTitle
{
    string label() => "title";
}
```

<!-- example one-body-per-method -->
```csharp
// app/Ticket.sharp
namespace App;

public class Ticket : ShowsLabel, ShowsTitle { }        // compile error: Ticket gets label from both ShowsLabel and ShowsTitle, so Ticket writes label
```

<!-- example one-body-per-method -->
```csharp
// app/Sticker.sharp
namespace App;

public class Sticker : ShowsLabel, ShowsTitle
{
    public override string label() => super<ShowsLabel>.label() + "/" + super<ShowsTitle>.label();
}
```

<!-- example one-body-per-method -->
```csharp
// app/Stray.sharp
namespace App;

public class Stray : ShowsTitle
{
    public string name() => super<ShowsLabel>.label();   // compile error: Stray does not implement ShowsLabel
}
```
<!-- run one-body-per-method
new Sticker().label();   // "label/title"
-->

### Choosing between default bodies

Call `super<Interface>.method()` to pick one of two default bodies a class inherits.

- `super<Interface>` names an interface the class implements, and is written only in the class's own methods.
- Replacing a default body takes `override`, as replacing a base class's method does. Implementing an interface method that has no default body takes none.
- A header trait replaces the base class's method, as PHP's `use` does, so the two count as one place.

A sub-interface replaces its parent's default body with `override`, and the most specific interface's body wins:

<!-- example sub-interface-defaults -->
```csharp
// app/Shows.sharp
namespace App;

public interface Shows
{
    string label() => "shows";
}
```

<!-- example sub-interface-defaults -->
```csharp
// app/ShowsMore.sharp
namespace App;

public interface ShowsMore : Shows
{
    override string label() => "more";             // compiles: replaces the default body of Shows
}
```

<!-- example sub-interface-defaults -->
```csharp
// app/ShowsLess.sharp
namespace App;

public interface ShowsLess : Shows
{
    string label() => "less";                     // compile error: replaces the default body of Shows, so it writes override
}
```

<!-- example sub-interface-defaults -->
```csharp
// app/Fancy.sharp
namespace App;

public class Fancy : ShowsMore { }                // gets label from ShowsMore
```
<!-- run sub-interface-defaults
new Fancy().label();   // "more"
-->

<!-- example php-trait-defaults -->
```php
use App\HasDesign;

class LegacyPage implements HasDesign
{
    use HasDesign\Defaults;                                 // gets designKey() from HasDesign's default body

    public array $claims = [];
    public string $designColumn = "design";

    public string $designLabel {                            // runs designLabel's default body
        get => $this->{'designLabel@App\HasDesign'}();
    }
}
```

### Interface constants and operators

Write a constant or an operator in an interface when every class that implements it shares them. An interface holds no storage.

<!-- example guide-interface-constants -->
```csharp
public interface Priced
{
    const string CURRENCY = "USD";

    int cents { get; }

    string label => `${this.cents} ${Priced.CURRENCY}`;
}
```

**An interface also holds constants and operators,** and no storage:

<!-- example interface-constants-and-operators -->
```csharp
// app/Priced.sharp
namespace App;

public interface Priced
{
    const string CURRENCY = "USD";                                     // compiles: an interface constant, read as Priced.CURRENCY
    int cents { get; }                                                 // compiles: abstract, each class gives it
    string label => `${this.cents} ${Priced.CURRENCY}`;                // compiles: a default body built from the interface's own members
    static int operator <=>(Priced a, Priced b) => a.cents <=> b.cents;   // compiles: every Priced compares by cents, so a < b works
    int count { get; } = 0;                                            // compile error: an interface holds no storage, so it gives no initial value
    law cheapFirst(Priced a, Priced b) => a.cents <= b.cents || a > b;  // compiles: each PHP# class that implements Priced proves it
}
```

Each class that implements `Priced`, without its refused line and its law, which the plain PHP `LegacyBook` below could not prove, gets its constant, its default body and its operator:

<!-- example interface-members-in-classes -->
```csharp
// app/Book.sharp
namespace App;

public class Book : Priced
{
    public int cents { get; }
    public Book(int cents) { this.cents = cents; }
}
```

<!-- example interface-members-in-classes -->
```csharp
// app/Rare.sharp
namespace App;

public class Rare : Priced
{
    public int cents { get; }
    public Rare(int cents) { this.cents = cents; }
    public override string label => "rare";                                  // replaces the default body
    public static int operator <=>(Rare a, Rare b) => b.cents <=> a.cents;   // two Rares compare by it, the dearest first
}
```

<!-- example interface-members-in-classes: statements -->
```csharp
Priced.CURRENCY;                       // "USD"
Book.CURRENCY;                         // "USD": an implementer reads it too
new Book(250).label;                   // "250 USD": the default body
new Rare(250).label;                   // "rare": Rare's own
Priced cheap = new Book(100);
Priced dear = new Book(900);
cheap < dear;                          // true: the interface's <=>
cheap <=> dear;                        // -1
new Rare(100) < new Rare(900);         // false: Rare's own <=> wins for two Rares
new Rare(100) < new Book(900);         // true: only the interface's <=> takes a Rare and a Book
List<Priced> mixed = [new Rare(900), new Rare(100)];
mixed.sortedBy(item => item).map(item => item.cents);   // [100, 900]: sortedBy orders as < on two Priced does
```

<!-- example interface-members-in-classes -->
```php
// app/LegacyBook.php
namespace App;

class LegacyBook implements Priced
{
    use Priced\Defaults;                                    // gets the default bodies, without which this class is a compile error

    public function __construct(public int $cents) {}

    public string $label {                                  // runs label's default body
        get => $this->{'label@App\Priced'}();
    }
}
```

<!-- example interface-members-in-classes: statements -->
```php
(new App\LegacyBook(250))->label;      // "250 USD"
App\Priced::CURRENCY;                  // "USD"
```

### Interfaces and plain PHP

Implement a plain PHP interface by naming it in the class header, as you name a PHP# one.

- An interface constant follows a class constant's rules, and is read through the interface or any class that implements it.
- An interface holds no storage, so a property it states gives no initial value, and a computed property's expression is its default body.
- An interface's law is proved by each PHP# class that implements it, and a plain PHP class that implements an interface with laws is a compile error, since plain PHP proves nothing (section 28).
- An interface's operator applies to every implementer, a plain PHP class included, as section 19 chooses every operator: from the types of both sides, the most specific one runs.
- A plain PHP class that implements an interface with default bodies uses `<Interface>\Defaults`, or it is a compile error that names the trait.
- A plain PHP class that extends or implements a PHP# type satisfies it as PHP links it: each method it declares or inherits, from the project or a package, fits the PHP declaration of the member it implements or overrides, by PHP's rules and without docblocks, or `sharp build` refuses the class's file. The next rule names the one exception: a method with no return type under an interface's member. That declaration erases the PHP# types, so `Self` is `static`, a `List` is `array`, a `Map` or a `Set` parameter, and such a result a plain PHP caller gets as its array, is `\Sharp\Map|array` or `\Sharp\Set|array`, a `Bytes` parameter, and such a result a plain PHP caller gets as its string, is `\Sharp\Bytes|string`, and `Any`, `Any?` and a type parameter without a bound declare no type. `sharp build` checks a plain PHP file only there, where it meets a PHP# declaration, and every other error in the file stays `sharp build`'s, as in a plain PHP project.
- Each PHP# call of an interface's member checks the result, so a plain PHP method that declares no return type implements the member, whether the class declares it or inherits it from a package, as Eloquent's `Model` declares `getMorphClass()`. The member keeps the type it states, and a result of another type throws a `TypeError` that names the member and the type it states as PHP# writes them. A `void` or `never` member has no result to check. A call of such a method on the class, or on `this` in a PHP# subclass, is a call of the member: it has the member's type and checks its result. The class takes one type for the method, so members of its interfaces that state different results are a compile error. The check reads each collection in the result, a tuple's included, but none of its elements, so a call costs the same however many the result holds, unless the type holds a `float`, an `Any` or an `Object`, which section 24 checks wherever a value enters from plain PHP. A method that declares a return type still fits the member's PHP declaration, and a plain PHP method that overrides a PHP# class's method still declares one, since a call of a class's method checks nothing.
- A check inside a generic method reads the method's type parameter as any type, and one inside a generic class's static method reads the class's so too. So a call that gives a generic method, or a generic class's static method, the type argument its result names checks the result against that type: `Repository.first<Order>(source)` checks for an `Order`, and the error names the call, `App.Repository.first()`. A call that gives such a method a type parameter of its own leaves the check to the call that gives that one.

<!-- example interface-member-untyped-implementer -->
```csharp
// app/Taggable.sharp
namespace App;

public interface Taggable
{
    string morphClass();
}
```

<!-- example interface-member-untyped-implementer -->
```php
// app/Photo.php
namespace App;

abstract class Record
{
    public function __construct(private $morph) {}

    public function morphClass()                       // declares no return type, as Eloquent's Model does
    {
        return $this->morph;
    }
}

class Photo extends Record implements Taggable {}      // compiles: each call of morphClass() checks its result
```

<!-- example interface-member-untyped-implementer -->
```csharp
// app/Stubs/Record.sharp
namespace App.Stubs;

import App.Photo;
import App.Record;

extern Photo uses none;
extern Record uses none;
```

<!-- example interface-member-untyped-implementer: statements -->
```csharp
Taggable photo = new Photo("photo");
photo.morphClass();                     // "photo"
new Photo("direct").morphClass();       // "direct": a call of Taggable.morphClass(), typed string
Taggable scan = new Photo(42);
scan.morphClass();                      // throws: "App.Taggable.morphClass(): Return value must be of type string, int returned"
```

### Plain PHP traits

List a plain PHP trait in the class header to use it. It is also a type.

**A plain PHP trait** is listed in the header with the base class and interfaces, and it is also a type. It works everywhere an interface does:

<!-- example plain-php-traits -->
```csharp
// app/Order.sharp
namespace App;

import Illuminate.Database.Eloquent.Model;
import Illuminate.Database.Eloquent.Factories.HasFactory;

public class Order : Model, HasFactory { … }
```

<!-- example plain-php-traits -->
```csharp
// app/Draft.sharp
namespace App;

import App.Legacy.Copies;

public class Draft : Copies { … }               // compiles: a trait may stand alone in the header, as an interface may
```

<!-- example plain-php-traits: statements
Any? entity = new LegacyEntity();
-->
```csharp
import Illuminate.Database.Eloquent.Factories.HasFactory;

if (entity is HasFactory f) { … }
public void seed(HasFactory owner) { … }
List<HasFactory> owners = [];
```

Reflection lists a class's traits, just as it lists the class's interfaces.

## 23. Namespaces and imports

Write `namespace App.Shop;` and `import Vendor.Name;`, with `.` between the parts and each part in Pascal case.

Namespace parts are separated with `.`, and imports use `import`. Every part of a `namespace` line is in Pascal case, as every type but the built-in ones is (section 24), so `namespace App.store;` is a compile error and `namespace App.Store;` compiles.

<!-- example namespace-and-import -->
```csharp
namespace App.Tenant.Store;
import App.Shop.Records.Entities.DatabaseEntity;
```

**Full names appear only in `namespace` and `import` lines.** Code uses the short imported name, so `.` in code is always member access. The last part of an import is always a class, or the namespace of a plain PHP library's functions and constants. A full class name inside code is a compile error that names the import to add. A module header names a namespace, as the `namespace` line does, so `module : App.Shop` compiles (section 32).

**No two namespaces import each other,** directly or through other namespaces, a parent and its child among them. The namespace is the folder, so the files of one namespace import each other freely. Each `import` that closes a cycle is a compile error that names the namespaces, the other file's import, and the two ways out: move the code, or declare an interface in one namespace that the other implements. An import one way compiles, from a parent to its child or from a child to its parent. A library's imports and the standard library's take part in no cycle, as they never reach the project's code.

<!-- example namespace-cycle -->
```csharp
// app/Tenant/Store/CartService.sharp
namespace App.Tenant.Store;

import App.Tenant.Store.Entities.Cart;    // compile error: `App.Tenant.Store` and `App.Tenant.Store.Entities` import each other (Cart.sharp imports CartService)

public class CartService { … }
```

<!-- example namespace-cycle -->
```csharp
// app/Tenant/Store/Entities/Cart.sharp
namespace App.Tenant.Store.Entities;

import App.Tenant.Store.CartService;      // compile error: `App.Tenant.Store.Entities` and `App.Tenant.Store` import each other (CartService.sharp imports Cart)

public class Cart { … }
```

A test file's imports are no edges of the namespace graph.

<!-- example test-file-imports -->
```csharp
// tests/A/ThingTest.sharp
namespace App.A;

import App.B.User;   // compiles, though App.B imports App.A: App.A's edges are its production files' imports

public class ThingTest
{
    public int testIt() => User.of(new Account());
}
```

### Plain PHP functions and namespaces

Import a plain PHP namespace and call its function as a member, as `Pdf.render(html)`.

**A plain PHP library's function is called through its namespace, as a member.** After `import Vendor.Pdf;`, the call is `Pdf.render(html)`. Importing a single function, or calling a function by its bare name, is a compile error, so every call outside the current class reads `Name.member(…)`:

<!-- example library-functions -->
```php
namespace Vendor\Pdf;

function render(string $html): string { return $html; }
```

<!-- example library-functions -->
```csharp
// app/Stubs/Pdf.sharp
namespace App.Stubs;

import Vendor.Pdf;

extern Pdf.render uses Files;
```

<!-- example library-functions -->
```csharp
// app/Invoices/Printer.sharp
namespace App.Invoices;

import Vendor.Pdf;

public class Printer
{
    public string print(string html) => Pdf.render(html);     // compiles: the function is called through its namespace
    public string draft(string html) => render(html);         // compile error: no function render exists
}
```

<!-- example library-functions -->
```csharp
// app/Invoices/Draft.sharp
namespace App.Invoices;

import Vendor.Pdf.render;                                     // compile error: import the namespace Vendor.Pdf, and call Pdf.render

public class Draft { }
```

**A function or constant a library declares outside any namespace has the namespace an `extern namespace` line gives its folder.** `extern namespace Illuminate.Foundation for abort;` in a `.sharp` file of `extern` declarations gives the folder of Laravel's `abort()`, with every function and constant of PHP's root namespace in it, the namespace `Illuminate\Foundation`. After `import Illuminate.Foundation;`, the call is `Foundation.abort(404)`, the value is `Foundation.abort`, and `extern Foundation.now uses Clock;` declares the effect of the `now()` beside it (section 29). The call runs PHP's `\abort(404)`. The line writes its namespace in full, or through the file's import of it, as `Foundation` after `import Illuminate.Foundation;`:

<!-- example library-root-functions -->
```php
namespace Illuminate\Foundation {
    class Application { }
}

namespace {
    function abort(int $code, string $message = ''): never { throw new RuntimeException($message, $code); }
}
```

<!-- example library-root-functions -->
```csharp
// app/Stubs/Laravel.sharp
namespace App.Stubs;

import Illuminate.Foundation;

extern namespace Illuminate.Foundation for abort;
extern Foundation.abort uses none;
```

<!-- example library-root-functions -->
```csharp
// app/Http/CartsController.sharp
namespace App.Http;

import Illuminate.Foundation;

public class CartsController
{
    public void missing() => Foundation.abort(404, "Cart not found.");   // compiles: the line gives abort's folder the namespace Illuminate.Foundation
    public void bare() => abort(404);                                    // compile error: no function abort exists
}
```

- **The line names a class, function or constant a library declares outside any namespace,** or it is a compile error. One of PHP's built-ins is no library's, except one of a PHP extension the standard library has no type for: `extern namespace ImageMagick for Imagick;` gives `ImageMagick` to every root class, function and constant of the extension that declares `Imagick`, as it gives a library's folder, and a name the standard library's own files reach, as `DateTimeImmutable` and `strlen`, stays the error a misspelled name gets, in the line and in a use through the namespace of a line that names another name of its extension.
- **A namespace a class already has is one only a folder that holds a class of it takes,** as `helpers.php` sits beside the classes of `Illuminate\Foundation`, and giving it to another folder is a compile error.
- **Without a line, a function of PHP's root namespace belongs to no namespace PHP# code imports,** whatever classes sit beside it, so `Foundation.abort(404)` is the error a missing function gets, as PHP's own built-ins are never named.
- **An import of that namespace is an import like any other,** so a module's `imports` list holds it to the list (section 32).
- **`global` is an ordinary name.** `global.levenshtein(a, b)` is a compile error that says `global` names no class, and no namespace the file imports, as `gadget.levenshtein(a, b)` is.

<!-- example extension-root-names -->
```csharp
// app/Stubs/ImageMagick.sharp
namespace App.Stubs;

import ImageMagick.Imagick;

extern namespace ImageMagick for Imagick;      // compiles: no standard library type does this job
extern Imagick uses none;
extern namespace Dates for DateTimeImmutable;  // compile error: Cannot find the plain PHP class, function or constant `DateTimeImmutable` outside any namespace.
extern namespace Profiler for ExcimerProfiler; // compiles: the prelude declares excimer
```

<!-- example extension-root-names -->
```csharp
// app/Media/Thumbnail.sharp
namespace App.Media;

import ImageMagick.Imagick;

public class Thumbnail
{
    public static void make(string path)
    {
        new Imagick(path).thumbnailImage(200, 0);   // compiles: runs PHP's \Imagick
    }
}
```

### Signatures of plain PHP

Write `extern` signatures in a `.sharp` file to state what a plain PHP library without types takes and gives.

**`extern namespace WordPress for WP_Post;` gives a library whose classes have no namespace the PHP# namespace `WordPress`.** The line stands in a `.sharp` file of `extern` declarations, and names a class of the library, which must be a plain PHP class outside any namespace, or it is a compile error. Its folder's namespace-less classes and functions are then `import WordPress;` and `WordPress.add_action(…)`, `import WordPress.WP_Post;` and `WP_Post`, and run PHP's `\add_action` and `\WP_Post`. A root class of another folder of the library takes no namespace from it. `extern WordPress.get_post uses Database;` declares an effect as any `extern` does (section 29), after `import WordPress;`. Two lines that name one folder and one namespace given to two folders are compile errors:

<!-- example extern-namespace -->
```php
namespace {
    class WP_Post { public function __construct(public string $post_title = '') {} }

    function add_action(string $hook, Closure $callback): bool { return true; }
}
```

<!-- example extern-namespace -->
```csharp
// app/Stubs/WordPress.sharp
namespace App.Stubs;

import WordPress;
import WordPress.WP_Post;

extern namespace WordPress for WP_Post;
extern WordPress.add_action uses none;
extern WP_Post uses none;
```

<!-- example extern-namespace -->
```csharp
// app/Blog/Feed.sharp
namespace App.Blog;

import WordPress;
import WordPress.WP_Post;

public class Feed
{
    public bool hook() => WordPress.add_action("init", () => { });   // compiles: runs PHP's \add_action
    public string title(WP_Post post) => post.post_title;            // compiles: WP_Post is PHP's \WP_Post
    public bool bare() => add_action("init", () => { });              // compile error: no function add_action exists
}
```

**PHP# code calls a method a plain PHP class declares,** by its PHP declaration or by its PHPDoc's `@method` or `@mixin`, as the checker reads them. A call only the class's `__call` or `__callStatic` answers, instance or static, is the error any undeclared method gets: on a `Bag` that declares `__call` and `__callStatic` alone, `bag.anything(1)` and `Bag.anything(1)` are refused with "Method `Bag.anything` does not exist.", where a call a `@mixin` declares, as Eloquent's `users.whereIn("id", ids)`, compiles and is typed by the method it names.

**An `extern` line states a plain PHP method's or function's signature,** so PHP# code calls it by types PHP# checks. The line is written in PHP# method order: the return type, the class and its type parameters, as in `Builder<TModel>`, the method, and the parameters. A PHP# call is checked against the signature the line states, never against the library's docblock, and `uses` follows it as on any `extern` line (section 29):

<!-- example typed-extern -->
```php
namespace Vendor\Routing;

function route(string $name, array $parameters = []): string { return '/' . $name; }

/** @template TModel */
final class Builder
{
    /** @return static */
    public function where($column, $value = null): static { return $this; }
}
```

<!-- example typed-extern -->
```csharp
// app/Http/RouteName.sharp
namespace App.Http;

public enum RouteName : string
{
    case Checkout = "checkout";
}
```

<!-- example typed-extern -->
```csharp
// app/Stubs/Routing.sharp
namespace App.Stubs;

import App.Http.RouteName;
import Vendor.Routing;
import Vendor.Routing.Builder;

extern string Routing.route(RouteName name) uses none;
extern Builder<TModel> Builder<TModel>.where(keyof TModel column, Any? value) uses Database;
```

<!-- example typed-extern -->
```csharp
// app/Http/Links.sharp
namespace App.Http;

import App.Order;
import Vendor.Routing;
import Vendor.Routing.Builder;

public class Links
{
    public string checkout() => Routing.route(RouteName.Checkout);   // compiles: plain PHP receives "checkout"
    public string bare() => Routing.route("checkout");               // compile error: route takes a RouteName
    public Builder<Order> paid(Builder<Order> query) => query.where(nameof(Order.status), "paid");   // compiles
    public Builder<Order> bareColumn(Builder<Order> query) => query.where("status", "paid");         // compile error: a string isn't a keyof Order, even one that names a member
}
```

- **The signature fits the library's native types, never its docblock.** Each stated parameter crosses to the native one, the stated return type takes the native one, and each native parameter after the stated ones has a default. A misfit is a compile error at the `extern` line, as `extern int Routing.route(RouteName name) uses none;` is: `route` returns a `string`. A native parameter without a type takes any stated type, so a line corrects a docblock that says `array` where the method reads an object. A native `callable` or `Closure` result is a function whose types PHP never declares, so any stated function type takes it, as `extern Function<int(int) uses none> Legacy.doubler() uses none;` states one (section 21).

### Arguments that cross to plain PHP

Pass a PHP# value to plain PHP as it is. Each value arrives as the PHP value the parameter declares, such as a backed case as its value.

<!-- example guide-crossing -->
```csharp
import Illuminate.Support.Facades.Log;

public class Notes
{
    public void note(string message)
    {
        Log.info(message);
    }
}
```

- **A backed case crosses as its value** where the native parameter declares only scalars, as `string $name` does, so plain PHP receives `"checkout"`. A `keyof T` crosses as the member's name (section 11.2).
- **A parameter takes a literal default, as a method's does,** and a call that leaves the parameter out passes the line's default to plain PHP, by the library's name, whatever default the library declares. A literal is a string shorter than 1000 bytes, an `int`, a `float`, `true`, `false`, `null`, `[]` for a `List` parameter, or `[:]` for a `Map` parameter. A default that runs code, as `int at = Hooks.now()`, is a compile error, and so is one the parameter's type does not take, as `int priority = "10"`. A call names an argument by the line's name only when the library's parameter at its place has that name, since PHP reads a named argument by the library's name.
- **A `callable` parameter takes any function value** (section 7), and crosses to a native `callable`, `Closure` or untyped parameter as the closure the value is.
- **A generic class writes its type parameters as it declares them,** as `Builder<TModel>` for Eloquent's `@template TModel`, and other names are a compile error.

A plain PHP method's optional array parameter stays optional through `[]` for a `List` parameter and `[:]` for a `Map` parameter, which a call that leaves it out passes as an empty PHP array. A list or a map that holds a value is no literal, a `Map` parameter takes no `[]`, which is an empty `List`, and a `List` parameter takes no `[:]`, which is an empty `Map` (section 12):

<!-- example extern-list-default -->
```php
namespace Illuminate\Support\Facades;

class DB
{
    public static function select(string $query, array $bindings = []): array { return [(object) ['bound' => count($bindings)]]; }
    public static function update(string $query, array $bindings = []): int { return count($bindings); }
    public static function delete(string $query, array $bindings = []): int { return count($bindings); }
}
```

<!-- example extern-list-default -->
```csharp
// app/Stubs/Database.sharp
namespace App.Stubs;

import Illuminate.Support.Facades.DB;

extern List<Object> DB.select(string query, List<Any?> bindings = []) uses Database;   // compiles: bindings defaults to an empty array
extern void DB.statement(string query, List<Any?> bindings = [1]) uses Database;      // compile error: a list that holds a value is no literal
extern int DB.update(string query, Map<string, Any?> bindings = [:]) uses Database;    // compiles: named bindings default to an empty array
extern int DB.delete(string query, List<Any?> bindings = [:]) uses Database;           // compile error: `[:]` is an empty Map. An empty List is written `[]`.
```

<!-- example extern-list-default -->
```csharp
// app/Plans/Catalog.sharp
namespace App.Plans;

import Illuminate.Support.Facades.DB;

public class Catalog
{
    public int plans() => DB.select("select * from plans").count();                  // compiles: the call passes bindings []
    public int plan(int id) => DB.select("select * from plans where id = ?", [id]).count();
}
```

**PHP itself is reached only through the standard library** (section 8). A built-in the standard library has no member for is declared with `[Import]`: `import Sharp.Interop.Import;`, then the attribute on a static method without a body makes each call run the PHP function it names. The signature is written in PHP# types, so each argument and the result cross as any plain PHP value does and are checked there, a `Map` argument passing as a PHP array and an array result arriving as the declared `List` or `Map`. The result crosses as an `extern` result of a built-in does, so a function type, alone or nullable, takes the native closure the function gives as it is, since PHP never declares a closure's types: `set_error_handler`'s previous handler arrives as the closure plain PHP installed. The declaration states its effects with `uses`, as any body-less declaration does. A function PHP doesn't declare throws PHP's `Error` that names it at the first call. `[Import]` on an instance method or a method with a body is a compile error, and so is a second `[Import]` of one function in the project, since PHP ignores the case of a function's name:

<!-- example built-in-through-import -->
```csharp
// app/Support/Words.sharp
namespace App.Support;

import Sharp.Interop.Import;

public static class Words
{
    [Import("levenshtein")]
    public static int distance(string from, string to);

    [Import("array_unique")]
    public static List<string> unique(List<string> items);
}
```

<!-- example built-in-through-import -->
```csharp
import App.Support.Words;

public class Search
{
    public int closeness(string query, string title) => Words.distance(query, title);   // compiles: runs PHP's levenshtein
    public List<string> tags(List<string> all) => Words.unique(all);                     // compiles: the result is renumbered
    public int bare(string query, string title) => levenshtein(query, title);           // compile error: no function levenshtein exists
}
```
<!-- run built-in-through-import
Search search = new Search();
search.closeness("cart", "carts");   // 1
search.tags(["a", "b", "a"]);        // ["a", "b"]
-->

### Exports and plain PHP constants

Write `[Export("name")]` on a static method when plain PHP must call it as the function `name`.

<!-- example guide-export -->
```csharp
import Sharp.Interop.Export;

public class Totals
{
    [Export("cart_total")]
    public static int total(int cents, int count = 1) => cents * count;
}
```

**`[Export("name")]` on a static method makes PHP see the global function `name`, which calls the method.** `import Sharp.Interop.Export;` names the attribute. The function passes its arguments, named ones included, to the method, whose PHP# types check each one, and returns the method's result. Every exported function is declared when Composer's autoloader loads PHP#'s package, before the app's code and before a library that requires PHP#, so a library that declares its own only when none exists, as WordPress's pluggable functions do, finds the project's first and skips its own. PHP# code still calls the method by its own name. `[Export]` on an instance method is a compile error, and so is a second export of one name in the project, which names both methods:

<!-- example exported-function -->
```csharp
// app/Auth.sharp
namespace App;

import Sharp.Interop.Export;

public class Auth
{
    [Export("auth_redirect")]
    public static string redirect(string to, int status = 302) => `${status} ${to}`;

    [Export("auth_check")]                                       // compile error: only a static method is exported
    public bool check() => true;
}
```

**A plain PHP constant is read through its namespace the same way.** `Pdf.DEFAULT_DPI` reads the library's after `import Vendor.Pdf;`, and a constant a library declares outside any namespace is read through the namespace an `extern namespace` line gives its folder, as a function is. A bare uppercase name is always the code's own constant, so a bare `DEFAULT_DPI` is a compile error. PHP's own constants are reached through the standard library, as `Int.MAX` and `Int.MIN` give the `int` bounds:

<!-- example library-constants -->
```php
namespace Vendor\Pdf;

const DEFAULT_DPI = 300;
```

<!-- example library-constants -->
```csharp
// app/Invoices/Layout.sharp
namespace App.Invoices;

import Vendor.Pdf;

public class Layout
{
    public int largest() => Int.MAX;                              // compiles: the standard library gives the int bounds
    public int dpi() => Pdf.DEFAULT_DPI;                          // compiles: the library's constant is read through its namespace
    public int bare() => DEFAULT_DPI;                             // compile error: no constant DEFAULT_DPI exists
}
```

**An import never carries `uses`,** because a library's effect lives in its one `extern` declaration (section 29).

### Standard library namespaces

Import a standard library class from its domain under `Sharp`, as `import Sharp.Encoding.Json;`.

**The standard library lives under one root, `Sharp`,** with one standard library namespace per domain:

- `Sharp.Text` holds the members of `string`, `Regex` and `Html`.
- `Sharp.Time` holds `Clock`, `Instant`, `Duration`, `Date`, `DateTime`, `TimeZone`, `Weekday` and `Month`.
- `Sharp.IO` holds `Files`, `Path`, `Console` and `ZipArchive`.
- `Sharp.System` holds `Process`, `ProcessResult`, `ChildProcess`, `PosixSignal` and `Environment`.
- `Sharp.Net` holds `Http`, `HttpRequest`, `HttpHeaders`, `RequestCookies`, `HttpResponse`, `HttpMethod`, `Url`, `Ip`, `IpAddress`, `IpFamily`, `Dns`, `Mail`, `MailMessage`, `MailAddress` and `SignedLinks`. `HttpRequest.headers` is an `HttpHeaders`, read by name in any case through `headers["accept-language"]`, so it finds the header on either protocol, and a loop over it gives each name lowercase with its value. `HttpRequest.cookies` is a `RequestCookies`, read by its exact name through `cookies["visitor"]` and looped the same way.
- `Http.send` takes an `HttpRequest`, whose last three arguments are optional. `connectTo`, an `IpAddress`, is where it connects in place of looking up the URL's host: TLS still checks the certificate against the URL's host, `Host` still names it, and the request opens a connection of its own. `connectTimeout` limits the connection alone, the name lookup, TCP and TLS, each redirect's from the start again, and counts a limit under 1 ms as 1 ms. A request on a kept connection connects to nothing, so the limit doesn't apply. `timeout` still limits the whole call. With `allowAutoRedirect`, `send` follows 300, 301, 302, 303, 307 and 308 with a `location`, which may be relative, up to 50 times, then returns the last answer. 300, 301 and 302 turn a POST into a GET, and 303 turns every method but HEAD into one, each with no body and no `Content-` header. 307 and 308 send the same method and body again. `Authorization` is dropped at the first redirect, and a redirect from https to http is returned, not followed. Without it, a 3xx is returned. `connectTo` with `allowAutoRedirect` throws `ArgumentException`, since it would follow a redirect to an address nobody checked.
- `Sharp.Collections` holds `SortedMap`, `SortedSet` and `PriorityQueue`.
- `Sharp.Data` holds `Database`, `PostgresDatabase`, `Notification`, `Page`, `Cache`, `Locks` and `LockTakenError`, the providers of `Locks`, `SystemLocks` and `RedisLocks`, the providers of `Cache`, `SystemCache` and `RedisCache`, the `RedisConnection` the Redis providers take, and the providers of `Database`, `SystemPostgresDatabase`, `SystemMySqlDatabase` and `SystemSqliteDatabase`.
- `Sharp.Logging` holds `Logger`, `LogLevel` and `SystemLogger`, which writes one JSON line to standard error for each record at or above the level `LOG_LEVEL` names, `Information` when it is not set.
- `Sharp.Globalization` holds `Localizer`.
- `Sharp.Encoding` holds `Json`, `Serialized`, `Base64`, `Hex` and `Compression`.
- `Sharp.Security` holds `Hash`, `Hmac`, `Secret` and `Hashed`.
- `Sharp.Interop` holds every API that names PHP, which a program imports only to work with plain PHP: `PhpGlobals` and `Superglobal`, the members of a plain PHP date and `toPhpDateTime()` in `PhpDates` and `PhpDateTimes`, and `PhpLiteral`.

**`Sharp` itself is imported by default,** together with the standard library's extensions on `string`, `int`, `float`, `List`, `Map` and `Set`. A bare `Int` is `Sharp.Int`, a bare `Math` is `Sharp.Math`, a bare `Decimal` is `Sharp.Decimal`, a bare `Key` is the standard attribute, and `name.trim()` needs no import. `Sharp` holds the number types and their enums, and `Bytes` (section 18): `Int`, `Float`, `Math`, `Decimal`, `BigInteger`, `RoundingMode`, `ByteOrder` and `Bytes`. A class the file declares or imports, or a class in the file's own namespace, shadows the default one, `Error` included (section 31):

<!-- example own-namespace-shadows -->
```csharp
// app/Shop/Math.sharp
namespace App.Shop;

public static class Math
{
    public static int square(int value) => value * value;
}
```

<!-- example own-namespace-shadows -->
```csharp
// app/Shop/Release.sharp
namespace App.Shop;

public class Release
{
    public int area(int side) => Math.square(side);                  // compiles: Math is App.Shop.Math, with no import
    public int larger(int a, int b) => Math.max(a, b);               // compile error: App.Shop.Math declares no max
}
```

### Exception types

Throw and catch PHP#'s own exception types, such as `ArgumentException`, which a file names with no import.

<!-- example guide-exceptions -->
```csharp
public class Prices
{
    public int first(List<int> values) => values.count() > 0 ? values[0] : throw new ArgumentException("empty");
}
```

**PHP# throws its own exception types, which `Sharp` declares and a file names with no import.** The standard library and the engine throw them, and each extends the PHP class it takes the place of, so plain PHP that catches that class catches it:

| Type | Thrown for | Extends |
|---|---|---|
| `ArgumentException` | an argument that breaks the precondition a callee states, with the `parameter` it names | `ValueError` |
| `ArgumentOutOfRangeException` | an argument outside the range its parameter takes, as an index past the end | `ArgumentException` |
| `InvalidOperationException` | a call the object's state doesn't allow, as `unwrap()` of an `Err` | `LogicException` |
| `FormatException` | text that doesn't hold the format it must, as JSON that doesn't parse | `UnexpectedValueException` |
| `DivideByZeroException` | a division or a remainder by zero | `DivisionByZeroError` |
| `OverflowException` | an arithmetic result outside the range of its type, as an `int` sum past `Int.MAX` | `ArithmeticError` |
| `IOException` | a read or a write that failed outside the program, as a file, a socket or a database | `RuntimeException` |

An exception class PHP# code declares extends one of the seven. A bare, imported or qualified name of the PHP class one of them takes the place of, `ValueError`, `InvalidArgumentException`, `OutOfRangeException`, `LogicException`, `UnderflowException`, `UnexpectedValueException`, `JsonException`, `DivisionByZeroError`, `ArithmeticError` or `RuntimeException`, is a compile error that names the type to write, and `sharp format` writes it. So is `Exception`, which a class PHP# code declares never extends. `Throwable`, which every exception is, `Attribute`, which makes a class an attribute, and `Countable` and `JsonSerializable`, which a plain PHP library asks a class to implement, need no import. Any other exception class in PHP's root namespace, as `PDOException` or `TypeError`, which a plain PHP library or the engine throws, is named through its import. A class of the same name that the file declares or imports, or one in the file's own namespace, shadows each by the same rule:

<!-- example standard-exceptions -->
```csharp
// app/Shop/Gauge.sharp
namespace App.Shop;

import PDOException;

public class Gauge : Countable                                                                                  // compiles: Countable is PHP's, with no import
{
    public int count() => 0;

    public int first(List<int> values) => values.count() > 0 ? values[0] : throw new ArgumentException("empty");   // compiles: ArgumentException is Sharp's, with no import

    public int last(List<int> values) => values.count() > 0 ? values[0] : throw new ValueError("empty");          // compile error: `ValueError` is no PHP# exception type. Write `ArgumentException`.

    public int stored(Function<int()> read)
    {
        try {
            return read();
        } catch (PDOException failure) {                                                                        // compiles: PDOException is PHP's, through its import
            return 0;
        }
    }
}
```

**PHP's other classes are names only the standard library uses.** A class, interface or enum PHP or one of its extensions builds in, such as `PDO`, `DateTimeImmutable` or `Random.Randomizer`, is the name a misspelling is in a `.sharp` file outside the standard library: its import is an import of no class, and its bare name names no type. The standard library has a type for each job: `Database` for a database, the types of `Sharp.Time` for a date, `Random` for random numbers, and `Files` for a file. A plain PHP library that reaches one is called as any library:

<!-- example built-in-classes -->
```csharp
// app/Shop/Stamp.sharp
namespace App.Shop;

import DateTimeImmutable;                                     // compile error: no class DateTimeImmutable exists

public class Stamp
{
    public int drivers() => PDO.getAvailableDrivers().count();  // compile error: no type PDO exists
}
```

**PHP 8.4's DOM is the standard library's way to read and write markup, an HTML page or an XML document, so a `.sharp` file names its classes through their namespace.** The standard library names `Dom.HTMLDocument`, `Dom.XMLDocument`, `Dom.Element`, `Dom.Node`, `Dom.NodeList`, `Dom.HTMLCollection`, `Dom.Text`, `Dom.Attr` and the rest of PHP's `Dom` namespace that reads and writes markup, and a file imports each by its full name, as `import Dom.HTMLDocument;`. `createFromString` and `createFromFile` read a document, `saveHtml` and `saveXml` write one, and an element's `innerHTML` and `outerHTML` give its markup. They run as PHP's own classes. PHP's older `DOMDocument` is one of PHP's other classes, so its import is still an import of no class:

<!-- example html-dom -->
```csharp
// app/Pages/Summary.sharp
namespace App.Pages;

import Dom.HTMLDocument;
import Dom.XMLDocument;

public static class Summary
{
    public static string? first(string html) => HTMLDocument.createFromString(html).querySelector("p")?.textContent;   // compiles: Dom.HTMLDocument is the standard library's

    public static string? entry(string xml) => XMLDocument.createFromString(xml).querySelector("entry")?.outerHTML;     // compiles: Dom.XMLDocument is the standard library's
}
```

### Import renames and name clashes

Import each class by its full name, as `import Sharp.Encoding.Json;`, and use its last part as the name.

<!-- example guide-imports -->
```csharp
import Sharp.Encoding.Json;

public class Wire
{
    public string written(List<int> values) => Json.encode(values);
}
```

**A static class in a standard library namespace needs one import line,** and the import's last part is the class, as for any class:

<!-- example standard-library-import: statements
Map<string, Any> payload = ["id": 1];
string text = "PHP#";
-->
```csharp
import Sharp.Encoding.Json;

Json.encode(payload);     // compiles
Base64.encode(text);      // compile error: Base64 is not imported
```

**`import X.Y as Z;` renames an import in this file only.** It compiles to PHP's `use X\Y as Z;`. Here the rename keeps the standard `Key`, which `import Cache.Key;` would shadow:

<!-- example import-rename -->
```csharp
import Cache.Key as CacheKey;                                    // renamed in this file only

public struct Entry
{
    public Entry(
        [Key("cache_key")] public CacheKey key { get; },         // Key stays the standard attribute, CacheKey is the library class
    ) { }
}
```

- **An imported name is used once per file.** Two `import` lines with the same name are a compile error, and so is an import named like a class the file declares. Renaming one of them fixes it.
- **A rename changes the name, not what is imported.** Other files keep the original name, and an `extern` written with the new name declares the same function, so section 29's one-declaration rule still counts it once.

**A class cannot share its full name with a namespace.** `Store.sharp` beside a `Store/` folder is a compile error, because both would be `App.Tenant.Store`. `Store/Store.sharp` is allowed, because it is `App.Tenant.Store.Store`. The rule also covers plain PHP classes the checker sees.

## 24. Built-in types and `Any`

Write the built-in types in lowercase, as `int` and `string`, and every other type capitalized.

Built-in types are lowercase: `int`, `float`, `bool`, `string`, `void`, `null`. Every other type is capitalized: `List`, `Money`, `Any`.

**Names** take one casing per kind:

- **PascalCase:** namespaces, types, type parameters, events and enum cases.
- **camelCase:** methods, properties, fields, parameters and locals.
- **UPPER_SNAKE_CASE:** constants.

<!-- example naming-cases -->
```csharp
// app/Billing/Status.sharp
namespace App.Billing;                                         // namespace

public enum Status : string { case Paid = "paid"; }            // type and enum case
```

<!-- example naming-cases -->
```csharp
// app/Billing/Invoice.sharp
namespace App.Billing;

public class Invoice<TLine : Line>                             // type and type parameter
{
    const MAX_LINES = 100;                                     // constant
    List<TLine> pendingLines = [];                             // field
    public string dueDate { get; set; } = "";                   // property

    public Money totalIn(string currency)                      // method and parameter
    {
        const lineCount = this.pendingLines.count();           // local
        …
    }
}
```

<!-- example naming-cases -->
```csharp
// app/Billing/InvoicePaid.sharp
namespace App.Billing;

public event InvoicePaid(int invoiceId, Money amount);         // event
```

A name that breaks the rule is a compile error, as in "Method name `TotalIn` should be in camel case."

**Names are case-sensitive,** so names that differ only in case are two names: `toJson()` and `toJSON()` are two methods, and `HtmlPage` and `HTMLPage` are two classes. Code reaches a declaration only by the name it declares, plain PHP code that calls PHP# code included. PHP's own classes and functions keep PHP's rule. A call written in another case reaches nothing, and the error names the declaration, as PHP# code's compile error "`App\Billing\Invoice` has no member `TotalIn`; did you mean `totalIn`?" and plain PHP's `Error` "Call to undefined method App\Billing\Invoice::TotalIn(); did you mean totalIn()?" do. A type written in another case names nothing either, as the compile error "Cannot find type `INVOICE`; did you mean `Invoice`?" says, and plain PHP's `new`, `instanceof`, `class_exists`, reflection, `unserialize` and autoloader find no class by it. A method that differs from an inherited one only in case is a second method, and an override names its parent's method exactly:

<!-- example exact-names: statements
public int totalIn(string currency) => 1;
-->
```csharp
this.totalIn("EUR");        // compiles
this.TotalIn("EUR");        // compile error: no member TotalIn; did you mean totalIn?
```

**A plain PHP class below a PHP# class overrides one twin by its exact name, and can't declare the other.** It is written in PHP, where two method names that differ only in case are one name. So a plain subclass of a class with `toJson()` and `toJSON()` may declare `toJSON()`, which overrides `toJSON()` alone, and declaring both is PHP's "Cannot redeclare". A plain class that implements a PHP# interface and uses its `Defaults` trait takes both twins from the trait, as two methods.

### Nullable and union types

Write `?` on every type that may hold `null`, as `string?`. A value of such a type is checked before use.

<!-- example guide-nullable -->
```csharp
public class Guest
{
    private string? nickname = null;

    public string name(string given) => this.nickname ?? given;
}
```

**A type holds null only when it is written with `?`,** for parameters, return types, properties and locals alike: `Customer?` may hold null, and `Customer` never does. Section 14.4 lists the compile errors for a `?` or a null check that cannot matter.

A `null` default needs the `?` too, for every type, on a field, a property or a parameter:

<!-- example null-defaults: members -->
```csharp
private string name = null;              // compile error: write string? name = null
private string? nickname = null;         // compiles
public string? nick() => this.nickname;
public void tag(string label = null)     // compile error: write string? label = null
```

**A union type is written inline,** such as `int|string`, anywhere a type goes. It compiles to PHP's own union type.

<!-- example union-types: members -->
```csharp
public User find(int|string id)
{
    if (id is int) { return User.byNumber(id); }
    return User.bySlug(id);   // id is a string here
}
```

- `is` narrows a union (section 21). After a branch that tested one type and returned, the code below it sees the types left.
- `List`, `Map` and `Set` share a union as every other type does, and `is` tells them apart.
- Alternatives that belong to the domain stay enums (section 20) and sealed interfaces (section 20.1).

**A union that holds null is written `(int|string)?`,** with the same `?` as any other type. `int|string|null` is a compile error that names `(int|string)?`, and `int|null` one that names `int?`.

- `null`, `true` and `false` are values, not types. `null` alone as a type is a compile error that says to write a type with `?` after it, as in `int?`. `true` or `false` alone, PHP's types, fails as a typo does.
- A built-in's failure never reaches PHP# code as `false`. An `[Import]` method (section 23) whose result type holds `null` and no `bool` reads the `false` its built-in returns for a failure as `null`, without PHP's warning for that failure, so `[Import("file_get_contents")] public static string? read(string path) uses Files;` gives `null` for a missing file. A result type without `null` throws the `TypeError` that names the function, and one that holds a `bool` gives the `false`.

<!-- example nullable-unions: members -->
```csharp
public (int|string)? find((int|string)? id)   // compiles
public int|string|null find2()                 // compile error: write (int|string)?
```

### Intersection types

Write `A & B` where a value must be both.

**An intersection type joins classes and interfaces with `&`,** such as `Shippable & Billable`, anywhere a type goes: a property, a parameter, a return type, a local and a pattern (section 21). A value is of it only when it is of every type it joins. A call from plain PHP that passes a value of only some of the types throws `TypeError`.

- **`&` joins classes and interfaces only.** `int & string` is a compile error at each member that is neither.
- **`&` joins at most one class,** with any number of interfaces, because an object extends one class chain. `Parcel & Box`, two classes, is a compile error.
- **A type written twice in one `&` is a compile error,** as it is in a union.
- **`&` binds tighter than `|`,** so `Shippable & Billable | Box` is the union of the intersection and `Box`. Parentheses, as in `(Shippable & Billable) | Box`, change nothing.
- **An intersection that holds null is written `(Shippable & Billable)?`.** `Shippable & Billable?` is a compile error that names it.

<!-- example intersection-types -->
```csharp
// app/Shipping/Shippable.sharp
namespace App.Shipping;

public interface Shippable { int weight(); }
```

<!-- example intersection-types -->
```csharp
// app/Shipping/Billable.sharp
namespace App.Shipping;

public interface Billable { int amount(); }
```

<!-- example intersection-types -->
```csharp
// app/Shipping/Parcel.sharp
namespace App.Shipping;

public class Parcel : Shippable, Billable
{
    public int weight() => 2;
    public int amount() => 30;
}
```

<!-- example intersection-types -->
```csharp
// app/Shipping/Box.sharp
namespace App.Shipping;

public class Box : Shippable
{
    public int weight() => 5;
}
```

<!-- example intersection-types -->
```csharp
// app/Shipping/Desk.sharp
namespace App.Shipping;

public class Desk
{
    public (Shippable & Billable)? last { get; set; } = null;           // compiles: holds both or null
    public int cost(Shippable & Billable item) => item.weight() * item.amount();
    public Shippable & Billable keep(Shippable & Billable item) => item;
    public string sort(Shippable & Billable | Box item) => item is Box ? "box" : "both";       // compiles: & binds tighter than |
    public string grouped((Shippable & Billable) | Box item) => item is Box ? "box" : "both";  // compiles: the same type
    public int count(int & string amount) => 0;                         // compile error: & joins classes and interfaces only
    public int both(Parcel & Box item) => 0;                            // compile error: & joins at most one class
    public int twice(Shippable & Shippable item) => 0;                  // compile error: Shippable is written twice
    public void hold(Shippable & Billable? item) { }                    // compile error: write (Shippable & Billable)?
    public int box() => this.cost(new Box());                           // compile error: a Box is Shippable, not Billable
}
```

<!-- example intersection-types: statements -->
```php
(new App\Shipping\Desk())->cost(new App\Shipping\Parcel());   // 60
(new App\Shipping\Desk())->cost(new App\Shipping\Box());      // compile error: cost takes a Shippable & Billable
(new App\Shipping\Desk())->sort(new App\Shipping\Box());      // "box"
```

### Integer arithmetic

Use `int` for whole numbers. An operation that overflows it throws `OverflowException`.

<!-- example guide-integers -->
```csharp
public class Area
{
    public int square(int side) => side ** 2;
}
```

**Integer overflow throws `OverflowException`** at the operation that overflows. PHP's silent change to `float` does not happen in PHP# code. A shift is not an overflow: `<<` drops the bits it shifts out, and a shift by a negative count throws `OverflowException` (section 19).

- `int ** int` is an `int`. A negative exponent throws `OverflowException`, because its result is no `int`. A `float` on either side gives a `float`: `2.0 ** -1` is `0.5`.

<!-- example int-power: statements
int side = 3;
int a = 2;
int b = 3;
-->
```csharp
let area = side ** 2;        // int
2 ** -1                      // compile error: `2 ** -1` is an `int` raised to a negative power, which throws: write `2.0 ** -1`
a ** b                       // int. Throws OverflowException at runtime when b < 0
2.0 ** -1                    // 0.5
```

**`/` on two integers truncates toward zero.** `/` with a `float` operand stays float division.

<!-- example integer-division: statements -->
```csharp
7 / 2          // 3
-7 / 2         // -3
7 / 2.0        // 3.5
```

- Division by zero throws `DivideByZeroException`.
- `Int.MIN / -1` throws `OverflowException`, because the result overflows.
- `/=` follows the same rules.
- Like `+` (section 18), what `/` does is chosen from the operand types the checker sees.

**An `int` where a `float` is expected is a compile error in PHP# code,** wherever a value lands, such as an assignment, an argument, a return, a property write, a list or map element, or a generic `T` that is `float`, as in `Cell<float>`.

<!-- example int-to-float: statements alone 1-4,6
int count = 3;
int n = 2;
-->
```csharp
float total = 0;                     // compile error: `int` is not `float`: write 0.0
float total = 0.0;                   // compiles
float price = count;                 // compile error: `int` is not `float`: convert with (float) count
float price = (float) count;         // compiles: the conversion is written out
Cell<float> cell = Cell.empty();
cell.put(2);                         // compile error: `int` is not `float`: write 2.0
cell.put(2.0);                       // compiles
cell.put((float) n);                 // compiles
bool same = cell.get() == 2.0;       // true
```

- A literal `0` is an `int`, whatever type the place expects.
- Arithmetic that mixes an `int` and a `float`, such as `count * 1.5`, gives a `float` and compiles.
- An `int` from plain PHP becomes a `float` wherever PHP# expects a `float`, such as a parameter, a generic `T` that is `float`, the elements of a `List<float>` or a `Set<float>`, and the values of a `Map<K, float>`. PHP# code then sees what its type says, so `cell.get() == 2.0` is true.

<!-- example plain-php-float-arguments: statements
$price = new App\Price();
$cell = App\Cell::empty();
$report = new App\Report();
-->
```php
<?php declare(strict_types=1);

$price->set(5);              // PHP# set(float value): value is 5.0
$cell->put(2);               // PHP# Cell<float>: the cell holds 2.0
$report->total([1, 2, 3]);   // PHP# total(List<float> amounts): amounts is [1.0, 2.0, 3.0]
```

### Converting values

Convert with a named method, as `toString()`, `int.parse(text)` or `float(value)`, and handle the `Result` of a `parse`.

**Converting values:**

<!-- example conversions: statements
import Illuminate.Http.Request;
Request request = new Request();
float price = 9.99;
Any? user = new User();
-->
```csharp
string text = request.input("qty") as string ?? ""; // an Any? is checked as a string first
const qty = Int.parse(text).unwrap();                // int, throws on "abc" and on "12abc"
const maybe = Int.parse(text).ok();                  // int?, null on "abc"
const cents = (int)(price * 100);                    // truncates toward zero
const admin = user as Admin;                         // Admin?, null if user is not one
const flag = request.input("flag") == "1";           // replaces (bool)
```

- `(int)` and `(float)` convert between `int` and `float`. `(string)` converts a number to a `string`.
- `(int)` truncates a `float` toward zero. A `float` too large for an `int`, or NaN, throws `OverflowException`.
- A string becomes a number only by parsing. `Int.parse(s)` and `Float.parse(s)` take a `string` and give a `Result` (section 31): the number, or an `Err` for a string that holds anything but a number, such as `"abc"` or `"12abc"`. Spaces around the number count too: `Int.parse(" 12 ")` is an `Err` whose message says to call `trim()` first. `ok()` gives the number or null, and `unwrap()` gives the number or throws. An `Any?` is checked with `as string` first.
- `Int.parse(s, radix)` reads a number in a base from 2 to 36, with the letters `a` to `z` in either case past 9: `Int.parse("ff", 16).unwrap()` is 255. A base outside 2 to 36 throws `ArgumentException`, since the base is the caller's, not the text's.
- An `int` and a `float` have number methods, from the standard library's extensions: `abs()`, `clamp(min, max)` and `format()`, which groups the digits in thousands. An `int` has `toHex()`, and `floorDiv(divisor)` and `mod(divisor)`, which round down where `/` and `%` round toward zero, so `(-7).floorDiv(2)` is -4 and `(-7).mod(2)` is 1. A `float` has `round(decimals)`, `floor()`, `ceil()`, `isFinite()` and `isNaN()`, as in `price.round(2)` and `total.format()`. `abs()` of the smallest `int` throws `OverflowException`, and a `clamp` whose minimum is above its maximum throws `ArgumentException`.
- `+`, `-` and `*` throw `OverflowException` past `Int.MAX` and `Int.MIN`. An `int`'s `checkedAdd`, `checkedSubtract` and `checkedMultiply` give null there instead, and `saturatingAdd`, `saturatingSubtract` and `saturatingMultiply` give `Int.MAX` or `Int.MIN`: `Int.MAX.checkedAdd(1)` is null, and `Int.MAX.saturatingAdd(1)` is `Int.MAX`.
- `Math` has `sqrt`, `pow`, `log`, `log10`, `exp`, `sin`, `cos`, `tan`, `asin`, `acos`, `atan` and `atan2`, which take radians, and the constants `Math.PI` and `Math.E`. Outside its domain a function gives NaN, as `Math.asin(2.0)` does.
- A class or an interface narrows only with `as`, which gives null, or with `as … ?? throw` (section 21).
- PHP# has no user-defined conversion operators, which would convert a value with no call written. A type converts only through a property or method it declares, such as `username.value`.
- `(bool)`, `(array)` and `(object)` do not exist. Conditions are `bool` (section 21), so a comparison such as `request.input("flag") == "1"` replaces `(bool)`. `(array)` and `(object)` are parse errors, as any form outside PHP# is (section 1), and the code below replaces them.
- PHP's cast aliases `(integer)`, `(double)`, `(boolean)` and `(binary)` do not exist.
- An `int` writes its 8 bytes with `toBytes(order)`, in the `ByteOrder` `Big` by default or `Little`, and `Int.fromBytes(bytes, order)` reads them back. The bytes are `Bytes`, as `Ip.toBinary` gives, and a negative `int` writes its two's complement. `Int.fromBytes` of any length but 8 throws `ArgumentException`.
- `Base64.encode(data, urlSafe: true)` writes the URL-safe alphabet of RFC 4648, with `-` and `_` for `+` and `/`, and no padding. `Base64.decode(text, urlSafe: true)` reads it with or without padding, and gives an `Err` on a `+` or a `/`.

<!-- example int-bytes: statements
import Sharp.Encoding.Base64;
import Sharp.Encoding.Hex;
-->
```csharp
Hex.encode(258.toBytes());                          // "0000000000000102"
Hex.encode(258.toBytes(ByteOrder.Little));          // "0201000000000000"
Int.fromBytes((-1).toBytes());                      // -1
Base64.encode(Hex.decode("fbff").unwrap(), urlSafe: true);   // "-_8"
Base64.decode("-_8", urlSafe: true).unwrap().toList();       // [251, 255]
Int.fromBytes("short".toBytes());                   // throws ArgumentException
```

### `Decimal` and `BigInteger`

Write `Decimal` for money and other exact decimals, and `BigInteger` for a whole number past `int`'s range.

<!-- example guide-decimal -->
```csharp
public class Money
{
    public string total(int units) => (Decimal.of(units) * Decimal.of(3)).toString();
}
```

**`Decimal` is an exact decimal number, and `BigInteger` an integer of any size.** Both are structs in `Sharp`, so they need no import, and run on PHP's bcmath, which every engine builds:

- `Decimal.parse(text)` reads digits with an optional sign and point, as `"-12.50"`, into a `Result`, and `Decimal.of(n)` takes an `int`. The digits after the point are its `scale`, so `"1.50"` has a scale of 2 and writes itself back as `"1.50"`.
- `+`, `-` and `*` give the exact result: a sum's scale is the larger of both, and a product's their sum. There is no `/`, because an exact quotient can have no end. `divide(divisor, scale, mode)` gives the quotient with `scale` digits after the point, and `round(scale, mode)` rounds the number to `scale` digits, both by a `RoundingMode`, `HalfEven` by default, as banks round. The modes are `HalfEven`, `HalfUp`, `HalfDown`, `Up` and `Down`, away from 0 and toward it, and `Ceiling` and `Floor`. A divisor of 0 throws `DivideByZeroException`.
- `==` and `<=>` compare the number, so `1.5 == 1.50` is true, and each keeps its scale.
- `BigInteger.parse(text)`, which gives a `Result`, and `BigInteger.of(n)` make one, `+`, `-` and `*` never overflow, and `/` and `%` round toward 0, as an `int`'s do. `pow(n)` raises it, and a negative exponent throws `OverflowException`, as `**` on an `int` does. `toString(radix)` writes it in a base from 2 to 36, and `toIntOrNull()` gives it as an `int`, or null past `Int.MAX` and `Int.MIN`.

<!-- example exact-numbers: statements -->
```csharp
Decimal.parse("0.1").unwrap() + Decimal.parse("0.2").unwrap() == Decimal.parse("0.3").unwrap();   // true
Decimal.parse("10").unwrap().divide(Decimal.parse("3").unwrap(), 2).toString();                   // "3.33"
Decimal.parse("2.5").unwrap().round(0).toString();                                                // "2": HalfEven rounds to the even neighbor
Decimal.parse("2.5").unwrap().round(0, RoundingMode.HalfUp).toString();                           // "3"
(Decimal.parse("1.50").unwrap() * Decimal.of(3)).toString();                                      // "4.50"
const past = BigInteger.parse("9223372036854775807").unwrap() + BigInteger.of(1);
past.toString();                                                       // "9223372036854775808"
past.toIntOrNull();                                                    // null
BigInteger.of(255).toString(16);                                       // "ff"
(BigInteger.of(-7) / BigInteger.of(2)).toString();                     // "-3"
Decimal.parse("1").unwrap() / Decimal.parse("3").unwrap();             // compile error: Decimal has no /, so call divide with a scale
```

### Time values

Hold a time as a `Sharp.Time` value, as `Instant` or `Duration`, never as a number of seconds.

**Time is values,** never an `int` of seconds or a format of PHP's letters. `Sharp.Time` holds them:

- An `Instant` is a point on the time line, which `Clock.now()` gives (section 29).
- A `Duration` is a length of time in nanoseconds.
- A `Date` is a day of the calendar, with no time and no time zone.
- A `TimeOfDay` is a time on a clock, with no date and no time zone, which writes itself as `"21:30:00"`. A `DateTime`'s `timeOfDay` gives its own.
- A `TimeZone` is a zone of the IANA time zone database, such as `Europe/Sofia`, or a fixed offset from UTC, such as `+03:00`.
- A `DateTime` is an `Instant` as the clocks of a `TimeZone` show it.

Each one's `toString()` writes ISO-8601, and its `parse` reads it back into a `Result`, whose `Err` names any other text. A `DateTime` writes its zone after the offset, as RFC 9557 does. A day or a zone that does not exist throws `ArgumentException`:

<!-- example time-values: statements
import Sharp.Time.Date;
import Sharp.Time.Duration;
import Sharp.Time.Instant;
import Sharp.Time.TimeZone;
-->
```csharp
const paid = Instant.parse("2026-10-22T18:30:00Z").unwrap();
paid.plus(Duration.ofHours(2)).toString();                    // "2026-10-22T20:30:00Z"
paid.inZone(new TimeZone("Europe/Sofia")).toString();         // "2026-10-22T21:30:00+03:00[Europe/Sofia]"
paid.inZone(TimeZone.utc).date.plusMonths(4).toString();      // "2027-02-22"
Date.parse("2026-01-31").unwrap().plusMonths(1).toString();   // "2026-02-28"
Date.parse("2026-10-01").unwrap().daysUntil(Date.parse("2026-10-22").unwrap()); // 21
Duration.parse("PT1H30M").unwrap().minutes;               // 90
Instant.parse("yesterday").ok();                          // null
new Date(2026, 2, 29);                                    // throws ArgumentException
```

Two `Date`s, `Instant`s, `Duration`s or `DateTime`s order with `<`, `<=`, `>` and `>=`. A `DateTime` orders by its instant and then by its zone's name, so its `<=>` is 0 exactly when `==` is true. A zone's name is spelled exactly as the time zone database spells it, so `EEST` and `europe/sofia` name no zone. A name of the database names a zone only when PHP runs it with the database's rules, so `CET`, `GMT` and `EST`, which PHP reads as a fixed abbreviation, name no zone, and `TimeZone.names()` leaves them out: name the region, as `Europe/Brussels`. A fixed offset from `-18:00` to `+18:00`, written as `+03:00`, names a zone. A test module binds `new FakeClock(instant)`, from `Sharp.Testing`, in place of the `SystemClock` the standard library's module binds, and its `now()` is that instant until the test moves it with `advance(duration)` (section 29). After `import Sharp.Interop.PhpDates;`, a plain PHP date, such as a Carbon, becomes an `Instant` with `toInstant()` or a `DateTime` with `toDateTime()`, and `toPhpDateTime()` turns an `Instant` back into a plain PHP date. After `import Sharp.Interop.PhpDateTimes;`, `toPhpDateTime()` turns a `DateTime` back into one. None of these four reads the clock.

A zone's `fixedOffset` is the offset of a zone whose clocks never change, read from the zone's rules and never from its name: a fixed offset, as `+03:00`, `UTC` and `Etc/GMT-3` each have one. A zone the database gives any change of offset, as `Europe/Sofia`, has none. A type that takes only a zone whose clocks follow a region's daylight saving refuses any zone that never changes its clocks in its constructor:

<!-- example time-zone-kinds: statements
import Sharp.Time.Duration;
import Sharp.Time.TimeZone;
-->
```csharp
public struct HomeZone
{
    public HomeZone(public TimeZone zone { get; })
    {
        if (zone.fixedOffset is Duration) {
            throw new ArgumentException(`A home zone follows a region's daylight saving, and the clocks of "${zone.name}" never change.`);
        }
    }
}

new TimeZone("+03:00").fixedOffset?.minutes;            // 180
new TimeZone("Etc/GMT-3").fixedOffset?.minutes;         // 180
TimeZone.utc.fixedOffset?.minutes;                       // 0
new TimeZone("Europe/Sofia").fixedOffset;                // null
new HomeZone(new TimeZone("Europe/Sofia")).zone.name;   // "Europe/Sofia"
new HomeZone(TimeZone.utc);                              // throws ArgumentException
```

A format is named by the text it writes, never by PHP's format letters. A `DateTime`'s `toOffsetString()` writes ISO-8601 with the offset and no zone, its `toSqlString()` a SQL `DATETIME`, and an `Instant`'s `toHttpDate()` the HTTP date of RFC 9110. `DateTime.parseLocal(text, zone)` reads a date and a time of day on a zone's clocks, with a space or a `T` between them. A `Date` and a `DateTime` give their `weekday` and `monthOfYear` as the enums `Weekday` and `Month`, whose `toString()` is the English name. Any other text is a template of the fields:

<!-- example time-texts: statements
import Sharp.Time.DateTime;
import Sharp.Time.Instant;
import Sharp.Time.TimeZone;
import Sharp.Time.Weekday;
-->
```csharp
const sofia = Instant.parse("2026-10-22T18:30:00Z").unwrap().inZone(new TimeZone("Europe/Sofia"));
sofia.toOffsetString();                                   // "2026-10-22T21:30:00+03:00"
sofia.toSqlString();                                      // "2026-10-22 21:30:00"
sofia.instant.toHttpDate();                               // "Thu, 22 Oct 2026 18:30:00 GMT"
sofia.weekday == Weekday.Thursday;                        // true
sofia.monthOfYear.toString();                             // "October"
DateTime.parseLocal("2026-10-22 21:30:00", TimeZone.utc).unwrap().toString(); // "2026-10-22T21:30:00+00:00[UTC]"
```

### Replacing `(array)` and `(object)`

Parse data into a struct in place of `(array)` or `(object)`, and write it back with `Json.encode`.

<!-- example guide-no-cast -->
```csharp
import Sharp.Encoding.Json;

public struct ImportedRow
{
    public ImportedRow(public int id { get; }, public string email { get; }) {}
}

public class RowWriter
{
    public string written(ImportedRow row) => Json.encode(row);
}
```

**Replacing `(array)` and `(object)`:**

<!-- example array-object-replacements: statements
import Sharp.Encoding.Json;
Object row = Rows.withId(1);
string email = "ada@example.com";
-->
```csharp
OrderRow order = OrderRow.parse(row).unwrap();             // replaces (array)row: a struct reads an object's public properties (section 10)
Map<string, Any> payload = ["id": 1, "email": email];
string json = Json.encode(payload);               // {"id":1,"email":"…"}: replaces json_encode((object)[…])
const data = (array)row;                          // parse error
const point = (object)["x": 1];                   // parse error
```

- **A JSON object** is a `Map` literal for a one-off payload, and a declared struct for a shape that repeats.
- **`Json.encode` encodes by the value's PHP# type,** so a `Map` is a JSON object and a `List` is a JSON array wherever it is, below an `Any` too, even when empty, and even when a `Map`'s keys run from 0 to n. A `Map` is an object the engine tells apart from a `List` (section 12).
- **A struct or a class is written by the fields its `parse` reads,** each under its key, a backed struct such as `Decimal` as its value, `"1.50"`, and a family's variant with its name under the tag's key (section 10), so `Json.parse<T>` reads back what `Json.encode` wrote.

<!-- example json-encoding: statements
import Sharp.Encoding.Json;
-->
```csharp
Map<string, int> none = [:];
Json.encode(none);                                // {}
List<int> empty = [];
Json.encode(empty);                               // []
Map<string, Any> loose = ["counts": none];
Json.encode(loose);                               // {"counts":{}}: an empty Map below Any is still an object
Map<string, Any> listed = ["counts": empty];
Json.encode(listed);                              // {"counts":[]}: an empty List below Any is still an array
```

### `Any`

Write `Any?` for a value whose type you do not know, and check it with `is`, `as` or `match` before you use it.

<!-- example guide-any -->
```csharp
public class Reader
{
    internal string text(Any? value)
    {
        if (value is string) {
            return value;
        }

        return "";
    }
}
```

**`Any` holds a value of any type except null. `Any?` also allows null.** A value of type `Any` must be checked with `is`, `as` or `match` before it can be used:

<!-- example any-checks: statements
import Sharp.Encoding.Json;
import Sharp.Encoding.JsonValue;
string body = "{}";
-->
```csharp
Any? payload = Json.parse<JsonValue>(body).unwrap().value;
payload.order;                              // compile error: check what payload is first
if (payload is WebhookPayload) {
    const total = payload.order.total;      // narrowed to WebhookPayload
}
```

**An unchecked `Any?` can be given a default or compared with a plain value:**

- `x ?? y` compiles and gives `Any`.
- `==` against a struct, enum, string, number, `bool` or collection compiles, and compares by value (section 19).
- `==` against an object, or against another unchecked `Any?`, is a compile error.
- `===` against an object compiles: it asks only whether both are the same object (section 19), so it is false when `x` holds no object.
- `${x}` in a template is a compile error until `x` is checked.

<!-- example unchecked-any: statements
Order order = new Order();
Any? other = 1;
-->
```csharp
Any? raw = Settings.raw("plan");
Any plan = raw ?? "free";          // compiles: ?? gives Any, a value that is never null
bool b = raw == "pro";             // compiles: compares with a string
bool c = raw == order;             // compile error: is raw the same object, or an equal value?
bool d = raw == other;             // compile error: other is an unchecked Any? too
string a = `plan: ${raw}`;         // compile error: check raw with is, as or match first
```

PHP's `mixed` is removed. Values coming from plain PHP that are typed `mixed` or untyped arrive as `Any?`. Parsing straight into a type, such as `Json.parse<WebhookPayload>(body)`, is the normal path: it reads any type a field `parse` reads can hold, as `List<Payment>`, the way a struct's `parse` reads that field (section 10), so it gives a `Result` whose one `ParseError` lists every bad part, and a type `parse` can't read is a compile error. A number or a bool must be one in the JSON, so `"2"` is no `int`. `Query.parse<Search>("q=shoes&page=2")` reads a query string the same way, and since a query holds only text, it reads a number or a bool from its text, so `page` is `2` and `page=x` is the one problem "page: expected int, got string 'x'". `Json.parse<JsonValue>(body)` gives any JSON value as a `JsonValue`, whose `value` is the `Any?` it holds, and two `JsonValue`s are `==` when their values are, at every depth:

<!-- example json-values: statements
import Sharp.Encoding.Json;
import Sharp.Encoding.JsonValue;
-->
```csharp
Json.parse<JsonValue>("{\"a\":[1,2]}").unwrap() == Json.parse<JsonValue>("{ \"a\": [1, 2] }").unwrap();       // true
Json.parse<JsonValue>("{\"a\":[1,2]}").unwrap() != Json.parse<JsonValue>("{\"a\":[2,1]}").unwrap();           // true
Json.parse<JsonValue>("{\"a\":1,\"b\":2}").unwrap() == Json.parse<JsonValue>("{\"b\":2,\"a\":1}").unwrap();   // true: an object's keys in any order
```

### JSON options

Pass `Json.encode` named options only where the defaults don't fit the reader of the JSON.

**`Json.encode` takes `escapeSlashes`, `escapeUnicode`, `keepZeroFraction`, `indent` and `escapeHtml`,** which default to `false`, `false`, `true`, `0` and `true`, its output without them. `escapeSlashes` writes `/` as `\/`, `escapeUnicode` writes each character outside ASCII as `\u` and its code, and `keepZeroFraction: false` writes `1.0` as `1`, so a payload can match the bytes another system signs. `escapeHtml` writes `<`, `>`, `&`, `'` and `"` inside a string as `\u003C`, `\u003E`, `\u0026`, `\u0027` and `\u0022`, so JSON put inside a `<script>` can't close it, and `escapeHtml: false` writes them as themselves, `"` as `\"`. `indent` writes each nested value on its own line, `indent` spaces deeper than its parent, with `": "` after a key and `[]` and `{}` for an empty value, so `indent: 4` writes the bytes of PHP's `JSON_PRETTY_PRINT`. A NaN or infinite `float` is written as `null`, since JSON has no number for it. A negative `indent` throws a `ArgumentException`:

<!-- example json-switches: statements
import Sharp.Encoding.Json;
Map<string, Any> payload = ["url": "https://example.com/a", "name": "école", "total": 1.0];
-->
```csharp
Json.encode(payload);                                                              // "{\"url\":\"https://example.com/a\",\"name\":\"école\",\"total\":1.0}"
Json.encode(payload, escapeSlashes: true, escapeUnicode: true, keepZeroFraction: false); // "{\"url\":\"https:\\/\\/example.com\\/a\",\"name\":\"\\u00e9cole\",\"total\":1}"
Json.encode(payload, keepZeroFraction: false);                                     // "{\"url\":\"https://example.com/a\",\"name\":\"école\",\"total\":1}"
Json.encode(["tags": ["a"], "none": [:]], indent: 2);                              // "{\n  \"tags\": [\n    \"a\"\n  ],\n  \"none\": {}\n}"
Json.encode(payload, indent: -1);                                                  // throws: "Json.encode: indent is -1, and it must be 0 or more"
Json.encode(["tag": "<b>"]);                                                       // "{\"tag\":\"\\u003Cb\\u003E\"}"
Json.encode(["tag": "<b>"], escapeHtml: false);                                    // "{\"tag\":\"<b>\"}"
Json.encode(Math.asin(2.0));                                                       // "null": NaN
Json.encode([1.5, Math.log(0.0)]);                                                 // "[1.5,null]": negative infinity
```

### `Secret` and `Hashed`

Declare a password, token or key as `Secret<string>`, and read it with `value` only where it is used.

<!-- example guide-secret -->
```csharp
import Sharp.Security.Secret;

public class Mailbox
{
    public Mailbox(public Secret<string> password { get; }) {}

    public int length() => this.password.value.length();
}
```

**`Secret<T>` and `Hashed<T>`, in `Sharp.Security`, keep a password, a token or a key out of plain sight.** A `Secret` holds its value in memory, and `value` gives it back. Its stored form, which `Json.encode` and `serialize` write and a field `parse` reads (section 10), is `{"encrypted": "…"}`: the value's own stored form encrypted with XChaCha20-Poly1305 under the newest key of the key ring `SHARP_KEYS`, bound to the type and field that hold it, as `App.SmtpAccount.password`, so it decrypts in no other field. `SHARP_KEYS` holds comma-separated `<id>:<base64 of 32 bytes>` keys, newest first, and `vendor/bin/sharp generate-key` prints a new one. A new key put first encrypts each new `Secret`, and text under an older key still decrypts while the ring holds that key. A field reads an object whose one key is `encrypted` as the encrypted form and any other value as the plain value, read as `T`, so `T` is any type with a stored form. A missing `SHARP_KEYS` throws `InvalidOperationException` "a Secret is encrypted with the keys in SHARP_KEYS, which is not set. Generate a key with `vendor/bin/sharp generate-key`.", and a `Secret` stored outside a field, as `Json.encode(new Secret<string>("x"))`, throws the `Error` a type with no stored form throws. A `Hashed` keeps only a hash of its value, so it gives no value back, and `verify(value)` checks a value against it. It hashes with Argon2id, a `string` as it is and any other value in its stored form, so `verify` also checks a bcrypt or Argon2id hash of a password that another system wrote. Its stored form is `{"hashed": "<PHC string>"}`, and a field reads an object whose one key is `hashed` as the hash and any other value as the value to hash. Both show as `**********`, in a template and in a plain PHP dump such as `var_dump`:

<!-- example secret-values: statements
import Sharp.Encoding.Json;
import Sharp.Security.Secret;
import Sharp.System.Environment;
public Example(private Environment environment) { }
private static void keys(Environment environment) { environment.setVariable("SHARP_KEYS", "spec:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA="); }
Example.keys(this.environment);
-->
```csharp
public class SmtpAccount
{
    public string host { get; }
    public Secret<string> password { get; }

    public SmtpAccount(string host, Secret<string> password)
    {
        this.host = host;
        this.password = password;
    }
}

const account = Json.parse<SmtpAccount>("{\"host\":\"smtp.example.com\",\"password\":\"hunter2\"}").unwrap();
account.password.value;                                                              // "hunter2"
`password: ${account.password}`;                                                     // "password: **********"
const stored = Json.encode(account);                                                 // {"host":"smtp.example.com","password":{"encrypted":"…"}}
Json.parse<SmtpAccount>(stored).unwrap().password.value;                             // "hunter2"
new SmtpAccount("smtp.example.com", new Secret<string>("hunter2")).password.value;   // "hunter2"
new SmtpAccount("smtp.example.com", "hunter2");                                      // compile error: password takes a Secret<string>, so write new Secret<string>("hunter2")
```

<!-- example hashed-values: statements
import Sharp.Encoding.Json;
import Sharp.Security.Hashed;
User a = new User("ada@example.com", new Hashed<string>("hunter2"));
User b = new User("ada@example.com", new Hashed<string>("hunter2"));
-->
```csharp
public class User
{
    public string email { get; }
    public Hashed<string> password { get; }

    public User(string email, Hashed<string> password)
    {
        this.email = email;
        this.password = password;
    }
}

const user = Json.parse<User>("{\"email\":\"ada@example.com\",\"password\":\"hunter2\"}").unwrap();
user.password.verify("hunter2");                                                         // true
user.password.value;                                                                     // compile error: a Hashed<string> gives no value back; check one with verify(value)
a.password == b.password;                                                                // compile error: two Hashed<string> never compare, since each has its own salt; check one with verify(value)
`password: ${user.password}`;                                                            // "password: **********"
const stored = Json.encode(user);                                                        // {"email":"ada@example.com","password":{"hashed":"$argon2id$v=19$m=65536…"}}
Json.parse<User>(stored).unwrap().password.verify("hunter2");                            // true
new User("ada@example.com", new Hashed<string>("hunter2")).password.verify("hunter2");   // true
new Hashed<int>(4821).verify(4821);                                                      // true
```

### `literal-string`

Where a query takes a column or a table name, pass a literal or the `value` of a string-backed enum case, never a composed string.

<!-- example guide-literal -->
```csharp
public enum SortColumn : string
{
    case Name = "name";
    case Date = "created_at";
}

public class Sorting
{
    public string column(SortColumn chosen) => chosen.value;
}
```

**A string-backed enum case's `value` is a `literal-string`,** wherever the case comes from, a parameter, a variable or a collection's element included, since every case's backing value is a literal. So the columns or tables a query may name are an enum, and the one chosen while the code runs reaches a plain PHP `literal-string` parameter, as Laravel's `orderByRaw` declares one, as one of the application's own names. Values still go through a query's bindings:

<!-- example allow-list-enums: statements
import Illuminate.Database.Query.Builder;
public enum SortColumn : string
{
    case Name = "name";
    case CreatedAt = "created_at";
}
Builder query = new Builder();
SortColumn column = SortColumn.CreatedAt;
string chosen = "created_at";
-->
```csharp
query.orderByRaw(column.value);                  // compiles: "created_at", one of the enum's own names
query.orderByRaw(SortColumn.Name.value);         // compiles
query.orderByRaw(chosen);                        // compile error: chosen is composed while the code runs
```

**A string fixed while the code compiles is a `literal-string` too,** as Psalm and PHPStan read one: a string literal, a constant, and a template or a `+` join whose parts are all literals or constants of type `int`, `float` or `string`:

<!-- example fixed-strings: statements
import Illuminate.Database.Query.Builder;
public enum Weights
{
    case One;

    public const int COUNT = 3;
    public const string LINEAR = `1.0 / ${Weights.COUNT} as weight`;
}
Builder query = new Builder();
string column = "created_at";
-->
```csharp
Weights.LINEAR;                                          // "1.0 / 3 as weight"
query.selectRaw(Weights.LINEAR);                         // compiles
query.selectRaw(`1.0 / ${Weights.COUNT} as weight`);     // compiles
query.selectRaw(`max(${column})`);                       // compile error: column is composed while the code runs
```

**A string fixed at compile time never selects.** `==`, `!=` and a `match` arm that compare a string with a `literal-string` pick one of a closed set of values, and a closed set of values is a backed enum, which `parse` reads where the data enters (section 20). So each is a compile error in every project, a library's included, and the error names both sides: "`==` compares `order.status` with `"paid"`, a string fixed at compile time, so it selects one of a closed set of values." Comparing with `""` tests for empty text, and its error names `isEmpty()` or `isNotEmpty()` (section 18). `equals` compares as `==` does, so `status.equals("paid")` and `"paid".equals(status, true)` are compile errors too. A search of a `List` or a `Set` compares each element by `==` (section 12), so `contains`, `indexOf` and `remove` select where the value is a `literal-string`, as `statuses.contains("paid")`, or where the collection is a literal of them, as `["paid", "due"].contains(order.status)`, and each is a compile error, while `tags.contains(tag)` compiles. `add` searches nothing, so `tags.add("new")` compiles. Two strings from data still compare as text, as `password == confirmation` does, and a text operation such as `line.startsWith("#")` or `text.split(",")` selects nothing. The standard library, a package in `vendor/` and a test file are exempt, a test file being a file in a folder `composer.json` lists under `autoload-dev`, so `Expect.that(Codes.format(123456) == "123-456")` in `tests/CodesTests.sharp` compiles where the same comparison in `app/` is an error, and the check reads only declared types, never a string's contents:

```text
if (order.status == "paid") { }           error: a compile-time string in ==, != or a match arm
if (order.status == OrderStatus.Paid) { } compiles: the value is a backed enum
if (name == "") { }                       error: call name.isEmpty()
if (password == confirmation) { }         compiles: two strings from data
if (["paid", "due"].contains(order.status)) { }   error: a search for a compile-time string
if (tags.contains(tag)) { }               compiles: a search for a string from data
```

### `Map` keys, names and `Object`

Write a struct for data with fixed field names, and a `Map` for keys that are data, such as ids.

<!-- example guide-keys -->
```csharp
public struct Row
{
    public Row(public string plan { get; }) {}
}

public class Plans
{
    public string of(Map<string, Row> rows, string id) => rows[id]?.plan ?? "free";
}
```

**A `Map` key is data.** A `literal-string` used as a `Map` key, read or written, as in `row["plan"]`, `row["plan"] = "pro"`, `row.get("plan")` or `row.set("plan", "pro")`, names a field of a fixed shape, which a struct declares (section 10), so it is a compile error in every project, a library's included: "`"plan"` is a string fixed at compile time, so it names a field of a fixed shape, not a key of a `Map`." `Settings.parse(row).plan` reads the field. A key from data, as in `counts[tag]`, is a `Map`'s own.

**A member's name is not a string fixed at compile time.** `nameof(Order.total)` has the type `keyof Order` (section 11.2), which names a member, so `column == nameof(Order.total)` and `row[nameof(Order.total)]` compile in a project.

**`Object` holds any object, and nothing else.** It compiles to PHP's `object`, and `Object?` adds null. Like `Any`, it has no members until `is` narrows it. An `Object` passes where `Any` is expected, and a plain PHP value typed `object` arrives as `Object`.

<!-- example object-type -->
```php
namespace Vendor\Registry;

final class Handles
{
    public static function of(object $value): int { return spl_object_id($value); }
}
```

<!-- example object-type: statements
import Vendor.Registry.Handles;
extern Handles uses none;
-->
```csharp
public class Ids
{
    internal static int identity(Object value) => Handles.of(value);   // compiles
    public static int identityOf(Any value) => Handles.of(value);    // compile error: Any may hold an int, and Handles.of takes an object

    internal static void sync(Object source)
    {
        source.id;                              // compile error: check what source is first
        if (source is Order order) { … }        // compiles
    }
}

Ids.identity(5);                                // compile error: 5 is not an object
```

## 25. Referring to classes

Write `typeof(Order)` to get a class value, typed `Class<Order>`.

**`typeof(X)`** is typed `Class<X>`, for any one type `X`. It works on every type parameter, a method's included, because every type argument reaches the running program (section 11). PHP's `Order::class` is removed.

<!-- example typeof-types
public class Example
{
    public void run<TItem>()
    {
        …
    }
}
-->
```csharp
Class<Order> type = typeof(Order);
type.attributes<Listen>();
typeof(TItem);
typeof(int);                    // the class value of int
typeof(int|string);             // the class value of int|string: a union is one type
typeof(List<Order>);            // the class value of a list of orders
typeof(Map<string, int>);
typeof(Self);                   // the class run was called on
```

**`typeof(TItem)` works for any type argument, including `int`.** It is a `Class<TItem>`, which can create objects, only when `TItem`'s bound is a class:

<!-- example typeof-type-parameters: members
import Illuminate.Support.Facades.Log;
-->
```csharp
public TItem make<TItem : Element>(string key)
{
    const type = typeof(TItem);
    return new (type)(key);                                      // compiles: TItem's bound is a class
}

public void log<TItem>(TItem value) { Log.info("type", ["class": typeof(TItem)]); }   // compiles, also when TItem is int

public TItem blank<TItem>()
{
    const type = typeof(TItem);
    return new (type)();                                         // compile error: TItem's bound is not a class
}
```

**`typeof` takes a type only. `Class.of(value)` gives an object's class.** For a value of type `T`, it is typed `Class<T>` and holds the object's runtime class, which may be a subclass of `T`.

<!-- example typeof-values: statements
import Illuminate.Support.Facades.Log;
Order order = new Order();
int id = 1;
-->
```csharp
Class<Order> type = Class.of(order);            // compiles: order's runtime class, which may be a subclass of Order
const fresh = new (type)(id);                   // compiles: a new object of that class
Log.info("saved", ["class": Class.of(order)]);  // compiles
typeof(order);                                  // compile error: typeof takes a type; write Class.of(order)
```

**`nameof(Counted)` gives a class's own name, and `name()` its full name with PHP#'s dots,** so a message names a class as PHP# code writes it:

<!-- example class-names -->
```csharp
// app/Orders/Counted.sharp
namespace App.Orders;

public class Counted { }
```

<!-- example class-names: statements
import App.Orders.Counted;
Counted row = new Counted();
-->
```csharp
nameof(Counted);                   // "Counted"
Class.of(row).name();              // "App.Orders.Counted"
typeof(Counted).name();            // "App.Orders.Counted"
```

### Properties and fields through reflection

Call `properties()` or `fields()` on a class value to read what a class declares or stores.

**`properties()` reads the properties a class declares, `fields()` what its objects store, and `typeArguments()` a type's type arguments,** so an ORM, a serializer or a form builder reads a class's declared types without plain PHP reflection. A property is the class's API and a field is storage, so a form builder reads `properties()` and a storage layer reads `fields()`. `properties()` gives a `List<Property>` of every property, at every visibility, its statics included, an auto-property, a computed one and one with accessors, whose `get` and `set` run its accessors, and no field, the class's own first and then those it inherits, in the order they are declared. `fields()` gives a `List<Field>` of every value the class's objects and the class store, in the same order: each field, and the storage of each auto-property no subclass may replace (section 6.1), one neither `virtual` nor `abstract`, and in a class open to subclasses no override but a `final override`, which has no accessor body, as `{ get; set; }`, `{ get; private set; }`, `{ get; init; }` and a constructor-promoted one, and each property of a plain PHP class that declares no hook, at every visibility, whether or not a subclass may replace it. A computed property, one with an accessor body and a PHP# `virtual` or `abstract` one store nothing a `Field` reads, so they have none, and an override a subclass may still replace has none, as a `virtual` property has none. The class value of a type that is no class, as `typeof(Object)`, `typeof(int)` or `typeof(List<int>)`, has no properties, methods or attributes. A `Property` has its `name`, its `type`, the declared type whole as a `Class<Any?>`, the `declaringClass` that declares it, its `visibility`, its `setVisibility`, the access modifier that reaches its `set` or `init`, or null for a get-only one, `isInitOnly`, which holds for one with an `init`, `isStatic`, `isExtern`, which holds for an `extern` one (section 14.3), `isVirtual`, which holds when a subclass may replace it, `isAbstract`, `isOverride`, `hasDefaultValue`, which holds for a declared initial value, constant or not, and `defaultValue()`, which evaluates it on each read, as `Parameter.defaultValue()` does, so `= new Draft()` gives a new `Draft` each time, and throws `ArgumentOutOfRangeException` for a property without one, and `attributes<TAttribute : Object>()`, as `Class<T>`'s own. A `Field` has its `name`, `type`, `declaringClass`, `visibility`, `isStatic`, `hasDefaultValue`, `defaultValue()` and `attributes<TAttribute : Object>()`, as a `Property` has them, an auto-property's those of the property, and `isInitialized(receiver)`, `get(receiver)` and `set(receiver, value)`, which read and write the storage. A `Visibility` is `Public`, `Internal`, `Protected` or `Private`, the access modifier that declares the member (section 5), so an `internal` member reads `Internal`:

<!-- example declared-types -->
```csharp
// app/Shelf/Product.sharp
namespace App.Shelf;

import App.Field;

public class Product
{
    [Field] List<string> tags = [];
    [Field] int? stock = null;
    public string name { get; } = "tea";
    public string label => this.name.uppercase();
    public int stocked() => this.tags.count() + (this.stock ?? 0);
}
```

<!-- example declared-types: statements
namespace App.Checkout;
import App.Field;
import App.Shelf.Product;
-->
```csharp
const properties = typeof(Product).properties();
properties.map(property => property.name);                  // ["name", "label"]: a field is no property
properties[0].visibility == Visibility.Public;              // true
properties[0].setVisibility;                                // null: name is get-only
const fields = typeof(Product).fields();
fields.map(stored => stored.name);                          // ["tags", "stock", "name"]: label stores nothing
fields[0].type == typeof(List<string>);                     // true
fields[0].type.typeArguments() == [typeof(string)];         // true
fields[1].type == typeof(int?);                             // true
fields[1].attributes<Field>().count();                      // 1
fields[1].declaringClass == typeof(Product);                // true
fields[1].visibility == Visibility.Private;                 // true
typeof(Map<string, int>).typeArguments() == [typeof(string), typeof(int)];   // true
```

### Methods through reflection

Call `methods()` on a class value to read the methods a class declares.

**`methods()` reads the methods a class declares.** It gives a `List<Method>` of every instance and static method, at every visibility, the class's own first and then those it inherits, in the order they are declared, without the constructor, which `constructor()` gives. A class value's member lists, and each fact a member reads, are read once and kept for the app's lifetime, so reading them again costs a lookup. It gives no method the compile makes for the engine, whose name holds `#`, as a class's `#fields`, and plain PHP's reflection, `get_class_methods()` and `method_exists()` find none either, since no PHP code can declare such a name. A `Method` has its `name`, its result `type` whole, `typeof(void)` for a `void` method and `typeof(never)` for a `never` one, which a `Class<void>` and a `Class<never>` hold, compare and key a `Map` as any class value, though no local is `void`, `isStatic`, `isVirtual`, `isAbstract`, `isOverride`, its `declaringClass` and `visibility`, as a `Property` has them, `attributes<TAttribute : Object>()`, and `parameters()`, a `List<Parameter>`. A `Parameter` has its `name`, `type`, `isOptional`, which holds when a call may leave it out, `isVariadic`, `hasConstantDefault`, which holds when it has a default that runs no code, `defaultValue()`, and `attributes<TAttribute : Object>()`. `defaultValue()` evaluates a default built from constants, by the rule a constant's value follows, as `null`, `0`, `[]`, `[:]`, a constant or an enum case, and throws `ArgumentException` for one that runs code, a `new`, a call or a lambda, without running any of it, so a reader reads it under any `uses` (section 29). A reader that fills a call's missing arguments leaves such an argument out, and the call runs the default under its own effects. A parameter without a default throws `ArgumentOutOfRangeException`. The type arguments of the class value stand for the class's type parameters, a class value without them reads each as the type parameter itself, and a plain PHP method gives its PHP types as PHP# writes them, as `properties()` does:

<!-- example declared-methods -->
```csharp
// app/Shelf/Crate.sharp
namespace App.Shelf;

public class Crate<TItem>
{
    public TItem? first(List<TItem> items, int limit = 1) => null;
}
```

<!-- example declared-methods: statements
import App.Shelf.Crate;
-->
```csharp
const methods = typeof(Crate<string>).methods();
methods[0].name;                                              // "first"
methods[0].type == typeof(string?);                           // true
methods[0].isStatic;                                          // false
methods[0].isVirtual;                                         // false: a PHP# method is closed unless `virtual`
methods[0].declaringClass.name();                             // "App.Shelf.Crate"
methods[0].visibility == Visibility.Public;                   // true
methods[0].parameters().map(parameter => parameter.name);     // ["items", "limit"]
methods[0].parameters()[0].type == typeof(List<string>);      // true
methods[0].parameters()[1].isOptional;                        // true
methods[0].parameters()[1].isVariadic;                        // false
methods[0].parameters()[1].hasConstantDefault;                // true
methods[0].parameters()[1].defaultValue();                    // 1
```

**`method(name)`, `property(name)` and `field(name)` read one member by its name,** as .NET's `Type.GetMethod(name)` does. Each gives the element of `methods()`, `properties()` or `fields()` whose `name` equals `name` exactly, so `typeof(Bin).method("weigh") == typeof(Bin).methods()[0]` holds and a `Map<Method, V>` key still matches, and gives null for a name no member has, and for a type that is no class, whose lists are `[]`. A read costs about what PHP's `ReflectionClass::getMethod` costs, whatever the class's member count: the first read of a class's members keeps a table of the list by name beside the list, and each later read is one hash lookup, where `methods().first(...)` runs its predicate once per method.

<!-- example member-by-name -->
```csharp
// app/Shelf/Bin.sharp
namespace App.Shelf;

public class Bin
{
    public int size { get; set; } = 0;

    public int weigh() => this.size;
}
```

<!-- example member-by-name: statements
import App.Shelf.Bin;
-->
```csharp
typeof(Bin).method("weigh") == typeof(Bin).methods()[0];      // true: the one `methods()` holds
typeof(Bin).method("missing");                                // null
typeof(Bin).property("size")?.name;                           // "size"
typeof(Bin).field("size")?.name;                              // "size"
typeof(Bin).field("absent");                                  // null
typeof(int).method("weigh");                                  // null: a type that is no class has no members
```

### Types through reflection

Call `kind()` and its neighbors on a class value to take a type apart, never a type's text.

**A class value takes any type apart,** so the type a member declares reads whole, as `typeof` gives it, and never as a text to parse. `kind()` gives its `TypeKind`: `Named` for a type with a name and its arguments, as `int`, `List<int>` and `Crate<Mark>`, `Union`, `Intersection`, `Tuple`, `Function` or `TypeParameter`. `isNullable()` holds for `T?` and a union that holds null, and `nonNullable()` gives the type without it. Each other member reads the type without its `?`: `typeArguments()`, each whole, and `genericDefinition()`, the generic type with no type arguments, for a named type; `unionMembers()` for a union, which never holds null; `intersectionMembers()` for an intersection, as `[typeof(Billable), typeof(Shippable)]` for `Shippable & Billable`, in the order PHP# spells the type; `tupleElements()`, each a `TupleElement` with its `name`, null for an element written without one, and its `type`; `parameterTypes()` and `returnType()` for a function type; and `bound()` for a type parameter, `Any?` where none is written, since such a type parameter takes `int` too (section 11). `typeParameters()` gives a generic type's type parameters, and a type parameter's `name()` is its own. A member of another kind gives `[]`, or throws `ArgumentOutOfRangeException` where it gives one value. `makeGenericType(arguments)` gives the type with its type arguments, and throws `InvalidArgumentException` on a count or a bound they break. `isAssignableTo(other)` holds when a value of the type fits `other`, as `is` answers it for such a value, so a framework that holds two class values only while the code runs, as a container binding an interface to a class, tests one against the other. Generic types follow their type parameters' variance, and unions and nullable types fit as `is` fits them:

<!-- example taking-types-apart -->
```csharp
// app/Shelf/Holder.sharp
namespace App.Shelf;

public class Holder<TItem>
{
    public [string method, int count] pair { get; set; } = ["get", 1];
    public Function<int(string)>? reader { get; set; } = null;
    public TItem? item { get; set; } = null;
}
```

<!-- example taking-types-apart: statements
import App.Shelf.Holder;
-->
```csharp
const properties = typeof(Holder).properties();
properties[0].type.tupleElements().map(element => element.name);   // ["method", "count"]
properties[1].type.isNullable();                                   // true
properties[1].type.nonNullable().kind() == TypeKind.Function;      // true
properties[1].type.parameterTypes() == [typeof(string)];           // true
properties[2].type.nonNullable().name();                           // "TItem"
typeof(Holder).typeParameters()[0].bound() == typeof(Any?);        // true
typeof(List<int>).genericDefinition() == typeof(List);             // true
typeof(List).makeGenericType([typeof(int)]) == typeof(List<int>);  // true
typeof(int?).nonNullable() == typeof(int);                         // true
```

<!-- example class-value-assignable: statements
public class CardPayment : Payment { }
-->
```csharp
typeof(CardPayment).isAssignableTo(typeof(Payment));            // true
typeof(List<int>).isAssignableTo(typeof(Iterable<Any?>));       // true, as `is` answers it
```

**A class value reads every fact its class's declaration states:** `baseType()`, the class it extends with the type arguments it gives it, or null; `interfaces()`, each with its type arguments; `traits()`, the plain PHP traits it, the classes it extends and those traits use, each once (section 22); `isAbstract()`, `isInterface()`, `isStruct()` and `isEnum()`; and an enum's `enumBackingType()`, null for a pure enum, and `enumCases()`, each an `EnumCase` with its `name`, its `value`, the case itself, its `backingValue`, null for a pure enum's, and `attributes<TAttribute : Object>()`:

<!-- example declared-facts -->
```csharp
// app/Shelf/Level.sharp
namespace App.Shelf;

public enum Level : int
{
    case Low = 1;
    case High = 2;
}
```

<!-- example declared-facts: statements
import App.Shelf.Level;
-->
```csharp
typeof(Level).isEnum();                                       // true
typeof(Level).enumBackingType() == typeof(int);               // true
typeof(Level).enumCases().map(found => found.name);           // ["Low", "High"]
typeof(Level).enumCases()[1].backingValue;                    // 2
typeof(Level).enumCases()[1].value as Level == Level.High;    // true
typeof(Level).baseType();                                     // null
```

### Constants and constructors through reflection

Call `constants()` on a class value to read the constants a class declares.

**`constants()` reads the constants a class declares.** It gives a `List<Constant>` of every constant, at every visibility, the class's own first and then those it inherits, in the order they are declared, without an enum's cases, which `enumCases()` gives. A `Constant` has its `name`, its `type`, the declared type whole, `Any?` for one declared without a type, the `declaringClass` that declares it, `value()`, which gives its value as `Any?`, and `attributes<TAttribute : Object>()`. `value()` reads the constant as a direct read from the calling code would, so a private one only from its class, which throws `Error` elsewhere, and a `Map` or `Set` constant gives the object a direct read gives:

<!-- example declared-constants -->
```csharp
// app/Shelf/Limits.sharp
namespace App.Shelf;

public class Limits
{
    public const int MAX = 10;
    public const Map<string, int> PER_SIZE = ["small": 2, "large": 5];
    private const string CODE = "lim";
}
```

<!-- example declared-constants: statements
import App.Shelf.Limits;
-->
```csharp
const constants = typeof(Limits).constants();
constants.map(constant => constant.name);                     // ["MAX", "PER_SIZE", "CODE"]
constants[0].type == typeof(int);                             // true
constants[0].value();                                         // 10
constants[1].type == typeof(Map<string, int>);                // true
constants[1].value() as Map<string, int> == Limits.PER_SIZE;  // true
constants[2].declaringClass == typeof(Limits);                // true
constants[2].value();                                         // throws Error
```

**`constructor()` and `createInstance` reach a class's constructor through its class value.** `constructor()` gives a `Constructor`, with its `visibility`, `parameters()` and `attributes<TAttribute : Object>()`, or null for a class without one. `createInstance(arguments)` creates an object of the class, with the class value's type arguments, by its constructor with the `List<Any?>` of arguments, which the calling code reaches as a direct `new` would. It throws `ArgumentException` for an abstract class, an interface or an enum, and for arguments the constructor's parameters don't take. Building an object has no effect, so it is pure for a class PHP# constructors build, and takes the constructor lines of the plain PHP classes its class value can name (section 29). A `Property` reads the state of such an object:

- **`isInitialized(receiver)`** holds when the property holds a value, so it is false for a `late` property no code has set. A `late` property is set once, so there is no reset.
- **`getter()` and `setter()`** give the property's `get` and `set` accessors as a `Method`, named `$name::get` and `$name::set` as PHP names a property hook, or null for a plain stored property. That is how code tells a property with accessors apart. Their `createDelegate` and `createInvoker` give a function that reads or writes the property, as `get` and `set` do.

<!-- example reflected-creation -->
```csharp
// app/Shelf/Account.sharp
namespace App.Shelf;

public class Account
{
    public int id { get; set; } = 0;
    public late string owner { get; set; }
    public int doubled => this.id * 2;

    public Account(string owner) { this.owner = owner; }
}
```

<!-- example reflected-creation: statements
import App.Shelf.Account;
-->
```csharp
const made = typeof(Account).createInstance(["ada"]);
made.owner;                                                   // "ada"
typeof(Account).createInstance([]);                           // throws ArgumentException
const properties = typeof(Account).properties();
properties[0].getter();                                       // null: id is stored
properties[2].getter()?.name;                                 // "$doubled::get"
properties[1].isInitialized(made);                            // true: the constructor set owner
```

### Family tags and `parse` through reflection

Call `withTag(name)` on a family's class value to get the variant a tag names.

**`withTag(name)` gives the variant of a family whose `[Key]` is `name`** (section 10), as a class value of the family, or null for a name the family has no variant of and for a class that is no family. It is pure, so a single-table-inheritance base builds the class a row stores with `new (typeof(Self).withTag(row.kind) ?? throw new ArgumentException(…))(…)`, which needs the base's constructor to be `required` (section 9).

<!-- example with-tag -->
```csharp
// app/Shipping/Shipment.sharp
namespace App.Shipping;

import Sharp.Tag;

[Tag("kind")]
public abstract class Shipment
{
    public required Shipment(public string label { get; }) { }

    public static Self fromRow(string kind, string label)
        => new (typeof(Self).withTag(kind) ?? throw new ArgumentException(`No shipment is of the kind ${kind}.`))(label);
}
```

<!-- example with-tag -->
```csharp
// app/Shipping/Letter.sharp
namespace App.Shipping;

import Sharp.Key;

[Key("letter")]
public class Letter : Shipment { }
```
<!-- run with-tag
import App.Shipping.Shipment;
Shipment.fromRow("letter", "to Bo").label;   // "to Bo"
Shipment.fromRow("crate", "none");           // throws: "No shipment is of the kind crate."
-->

<!-- example class-tag: statements
import Sharp.Key;
import Sharp.Tag;
public machine JourneyStatus : string
{
    case Open = "open" { public JourneyStatus.Completed complete() => JourneyStatus.Completed; }
    final case Completed = "completed";
    public static JourneyStatus.Open enter() => JourneyStatus.Open;
}
[Tag("type")]
public sealed interface Tender { }
[Key("card")]
public struct Card : Tender { public Card(public string last4 { get; }) { } }
public class Example
{
    public void run()
    {
        …
    }
}
-->
```csharp
typeof(JourneyStatus.Completed).tag();              // "completed"
typeof(JourneyStatus).withTag("completed");         // typeof(JourneyStatus.Completed)
typeof(Card).tag();                                 // "card", from [Key("card")]
typeof(JourneyStatus).tag();                        // null: the machine is no variant
```

**`parse(value)` builds a `T` from a stored value, as `T`'s `parse` reads it (section 10),** lists, maps and scalars already read, and gives a `Result<T, ParseError>` whose one `ParseError` lists every bad part. It builds an object, which has no effect (section 29), so it runs only pure readers and has only its own text read's effects: `T`'s own `parse`, each declared variant's for a family, and the readers of the classes a type that is no class holds, so `typeof(int).parse(5)` and `typeof(List<Saved>).parse(rows)` are pure, and so is `parse` through a `Class<Object>`. `parse` builds only a class whose construction is pure: a PHP# class, struct or family whose constructors and every class it extends are PHP#'s, or a plain PHP class whose constructor's `extern` line says `uses none`. Where the checker knows the class, through `typeof(X)` or the type argument a call gives, building any other is a compile error at that call: "`Connection`'s constructor has the effect `Database`, so `parse` can't build it.", with "Build it with `new`." as the help. Through a class value whose class it doesn't know, `parse` builds no such class and gives a `ParseError`:

<!-- example class-decode: statements
public machine LinkStatus : string
{
    case Draft = "draft" { public LinkStatus.Published publish() => LinkStatus.Published; }
    final case Published = "published";
    public static LinkStatus.Draft enter() => LinkStatus.Draft;
}
public class Page
{
    public Page(public string title { get; }) { }
    public LinkStatus status { get; private set; } = LinkStatus.enter();
}
-->
```csharp
const row = ["status": "draft", "title": "Home"];
typeof(Page).parse(row).unwrap();                       // a Page whose status is LinkStatus.Draft, read by its tag
typeof(Page).parse(["title": 5]).unwrap();              // throws InvalidOperationException: title: expected string, got int 5
```

<!-- example decode-effects -->
```csharp
namespace App.Shop;

import Connection;                                                               // plain PHP: extern Connection uses Database;
import Sharp.Time.Clock;
import Sharp.Time.Instant;

public final class Label { public Label(public string text { get; }) { } }

public final class Order
{
    public Instant placedAt { get; }
    public Order(Clock clock) { this.placedAt = clock.now(); }                  // compile error: Order.Order calls Clock.now, which has the effect Clock, and a constructor has no effects
}

internal interface Reading { Object load(Map<string, Any?> fields); }             // pure

public final class Rows : Reading
{
    public Object load(Map<string, Any?> fields)
    {
        Class<Object> kind = typeof(Label);
        return kind.parse(fields).unwrap();                                      // compiles: every reader is pure
    }
}

public final class Store
{
    internal static T read<T : Object>(Map<string, Any?> held) => typeof(T).parse(held).unwrap();   // compiles: pure
    internal static Label label(Map<string, Any?> held) => Store.read<Label>(held);                 // compiles
    public static Connection link(Map<string, Any?> held) => Store.read<Connection>(held);        // compile error: Connection's constructor has the effect Database, so parse can't build it. Build it with `new`.
}
```

### Property reflection and delegates

Key a `Map` by a reflection value to hold one entry per member.

**Each reflection value keys a `Map` and joins a `Set` as the member it reflects,** however often reflection read it. Two `Method`s, two `Property`s, two `Field`s, two `Constant`s and two `Constructor`s are equal when one class declares them under one name, two `Parameter`s when they are one position of one method, two `EnumCase`s when they are one case of one enum, and two `TupleElement`s when they have one name, or none, and one type. Equal values share their `hash()`, so `Map<Method, List<Relation>>` compiles:

<!-- example reflection-keys: statements
public class Ledger { public int total { get; set; } = 0; public int add(int amount) => this.total + amount; }
-->
```csharp
typeof(Ledger).methods()[0] == typeof(Ledger).methods()[0];   // true
Map<Method, List<string>> uses = [typeof(Ledger).methods()[0]: ["audit"]];
uses[typeof(Ledger).methods()[0]] ?? [];                      // ["audit"]
Map<Property, int> reads = [typeof(Ledger).properties()[0]: 1];
reads[typeof(Ledger).properties()[0]] ?? 0;                   // 1
```

**A class value of a built-in generic type answers `is` as a user generic's does,** so `typeof(List<string>)` is a `Class<List>`, a `Class<List<Any?>>` and a `Class<Iterable<Any?>>`, and a `Map`'s and a `Set`'s class values are a `Class<Map>`, a `Class<Set>` and a `Class<Iterable<Any?>>`, as `typeof(Crate<Mark>)` is a `Class<Crate>`.

**`get` and `set` use a property through its reflection, and `createDelegate` and `createInvoker` call a method through its.** They are the one way PHP# names a member by a value (decision 94). `property.get(receiver)` gives the property's value as `Any?`, running a computed property's `get`, and `property.set(receiver, value)` writes it. Each reaches the property as a direct use from the calling code would: a private member only from its class, a protected one from the class and its subclasses, and an `internal` one from its namespace and those below it, plain PHP's code included. The standard library reads and writes an object the app hands it, as `Sharp.Data` does an entity and `RoutePath` a route, whatever the access of its class and members, and the app's own code keeps its access rules. A use the calling code can't make throws `Error`, as does a write of a get-only property. Each value is checked against its type as a direct PHP# use's is, so a wrong one throws `TypeError`, and so does a receiver that isn't of the property's class. `property.isInitialized(receiver)` and `property.hasDefaultValue` only read the declaration and the object, so each is pure. `get` and `set` each run code its caller can't see, a `get` or a `set`, so each may have every effect (section 29), and code that must keep to its `uses`, as an implementation of a pure interface method, can't call it. A `Field` is how that code reads and writes what an object stores:

<!-- example reflection-calls -->
```csharp
// app/Shelf/Counter.sharp
namespace App.Shelf;

public class Counter
{
    public int count { get; set; } = 1;
    public int doubled => this.count * 2;
}
```

<!-- example reflection-calls: statements
import App.Shelf.Counter;
-->
```csharp
const counter = new Counter();
const properties = typeof(Counter).properties();
properties[0].set(counter, 5);
properties[0].get(counter);                                   // 5
properties[1].get(counter);                                   // 10
properties[1].set(counter, 4);                                // throws Error
```

**`createDelegate<TFunction>()` makes a method a value of the function type `TFunction`, so a call through reflection keeps to a `uses`.** `method.createDelegate<Function<Relation(Order) uses Database>>()` gives a function that calls the method. An instance method takes its receiver as the type's first parameter, of the class value `methods()` read it from, of a class below it, or of a class it extends, `Object` included, so a base class walks a subclass's methods with its own type, and a call with a receiver of another class throws `TypeError`. A static method takes no receiver and runs on that class value. `property.getter()` and `property.setter()` give their accessor's value the same way, so `getter().createDelegate<Function<int(Order)>>()` reads a computed property. The method fits the type as a function assigned to it must (section 21): the type passes each parameter the method needs, each parameter type it passes is within the method's, the method's result is within the type's, and a sync method's result fits `void` and `Any?`, and the type's `uses` lists each effect the method's body has (section 29). A plain PHP method has the effects its `extern` line declares, read as a call reads them, and every effect when the line says `uses any`, so `Function<string(IOException)>` holds `getMessage`, which the standard library declares pure. A method that doesn't fit throws `ArgumentException` that names it and the reason, as "`App.Shop.Order.notify` has the effect `App.Shop.Mailer`, and `Function<int(App.Shop.Order) uses Sharp.Data.Database>` allows only `Sharp.Data.Database`.", and so does a call on a receiver whose override has an effect the type doesn't list. So a call of the value has only the effects its type lists, the checker types the call by the type alone, and `createDelegate` itself is pure. The calling code reaches the method as a direct call would when it makes the value:

<!-- example reflection-delegates -->
```csharp
// app/Shop/Related.sharp
namespace App.Shop;

[Attribute]
public class Related
{
}
```

<!-- example reflection-delegates -->
```csharp
// app/Shop/Relation.sharp
namespace App.Shop;

public class Relation
{
    public Relation(public string name { get; }) { }
}
```

<!-- example reflection-delegates -->
```csharp
// app/Shop/Relations.sharp
namespace App.Shop;

public interface Relations
{
    List<Relation> relations() uses Database;
}
```

<!-- example reflection-delegates -->
```csharp
// app/Shop/Model.sharp
namespace App.Shop;

public abstract class Model : Relations
{
    public List<Relation> relations()
        => typeof(Self).methods()
            .filter(method => method.attributes<Related>().count() > 0)
            .map(method => method.createDelegate<Function<Relation(Model) uses Database>>()(this));   // compiles: each call has only Database
}
```

### `createInvoker`

Call `createInvoker` on a `Method` when a dispatcher calls methods that take different parameters.

**`createInvoker<TFunction>()` makes a method a value that takes its arguments as one list, so a dispatcher that calls methods of their own parameters keeps to a `uses`.** `method.createInvoker<Function<Any?(Object, List<Any?>) uses Database>>()` gives a function that calls an instance method on the receiver it takes first with the `List<Any?>` of arguments, and `Function<Any?(List<Any?>)>` one that calls a static method on the class value `methods()` read it from. The method fits `TFunction` as it fits `createDelegate`'s, by its receiver, its result and its effects, and one that doesn't fit throws the same `ArgumentException`, but the type passes the one list in place of the method's parameters. A call checks each value of the list against the parameter at its place, as a direct call does, so a wrong one throws `TypeError` that names the parameter. A parameter the list leaves out takes its default when the default runs no code, as `Parameter.defaultValue()` reads it. The call throws `ArgumentException` for a default that runs code, which it never runs, and `ArgumentCountError` for a required parameter the list leaves out or a value past the last parameter. So a call of the value has only the effects its type lists, its result is within the type's, and `createInvoker` itself is pure:

<!-- example reflection-invokers -->
```csharp
// app/Shop/Billing.sharp
namespace App.Shop;

public class Billing
{
    public string pause(string reason, int days) => `${reason} for ${days} days`;

    public static string create(string name, string plan = "normal") => `${name} on ${plan}`;
}
```

<!-- example reflection-invokers: statements
import App.Shop.Billing;
-->
```csharp
const billing = new Billing();
const pause = typeof(Billing).method("pause") ?? throw new ArgumentOutOfRangeException("name", "pause");
const create = typeof(Billing).method("create") ?? throw new ArgumentOutOfRangeException("name", "create");
const paused = pause.createInvoker<Function<string(Object, List<Any?>) uses Database>>();
const created = create.createInvoker<Function<string(List<Any?>)>>();
paused(billing, ["moving", 30]);                              // "moving for 30 days"
paused(billing, [30, "moving"]);                              // throws TypeError
paused(billing, ["moving"]);                                  // throws ArgumentCountError
created(["Acme"]);                                            // "Acme on normal"
created(["Acme", "pro", 3]);                                  // throws ArgumentCountError
pause.createInvoker<Function<string(List<Any?>)>>();          // throws ArgumentException
```

### Fields through reflection

Call a `Field`'s `get` and `set` to reach its storage.

**A `Field` reads and writes storage, so it runs no code a project wrote.** `field.get(receiver)` and `field.set(receiver, value)` reach the storage as a direct use from the calling code would, with the access and type checks of `Property.get` and `set`, an auto-property's storage as its `get`, and its `set` or `init`, do. An `init` property's storage takes a write only while it holds no value, as only the object's creation writes it, and a write after that throws `Error`. They run no accessor, so `field.get`, `field.set` and `field.isInitialized` are pure, and a storage layer held to `uses Database` reads and writes a row through `fields()`. A receiver whose class gives the property an accessor, as a PHP 8.4 subclass may by declaring it again, throws `Error` from `get` and `set`, which run neither accessor. A static's `get` and `set` throw `Error` before its class has run its initial values. `field.defaultValue()` runs an initial value that is not constant, so it has the effects of the initial values it can run, as `property.defaultValue()` has (section 29). Reading the storage never makes a `Property` pure: `property.get` still runs whatever accessor the property has:

<!-- example reflection-effects -->
```csharp
// app/Shelf/Audit.sharp
namespace App.Shelf;

internal interface Audit
{
    Any? read(Object target);
}
```

<!-- example reflection-effects -->
```csharp
// app/Shelf/FieldAudit.sharp
namespace App.Shelf;

internal class FieldAudit : Audit
{
    private int count = 1;

    public int reads() => this.count;

    public Any? read(Object target) => typeof(FieldAudit).fields()[0].get(target);   // compiles: a field's read runs no code
}
```

<!-- example reflection-effects -->
```csharp
// app/Shelf/PropertyAudit.sharp
namespace App.Shelf;

internal class PropertyAudit : Audit
{
    public int count { get; } = 1;

    public Any? read(Object target) => typeof(PropertyAudit).properties()[0].get(target);   // compile error: read must be pure, and get may have every effect
}
```

**A class value creates and reflects the class it holds, which code picks while it runs.** `typeof` and `Class.of` give one, and a `Class<T>` field, parameter or local holds one:

<!-- example class-values -->
```csharp
// app/Element.sharp
namespace App;

public abstract class Element
{
    public required Element(string key) { … }
    public static string defaultTag() => "div";
}
```

<!-- example class-values -->
```csharp
// app/FormBuilder.sharp
namespace App;

import Illuminate.Database.Eloquent.Model;

public class FormBuilder
{
    Map<string, Class<Element>> elements = ["form": typeof(FormElement), "input": typeof(InputElement)];

    public Element make(string kind, string key)
    {
        const type = this.elements[kind] ?? throw new UnknownElement(kind);   // Class<Element>, with no type written
        return new (type)(key);                                                // compiles: Element's constructor is required
    }

    public string tagFor(string kind)
    {
        const type = this.elements[kind] ?? throw new UnknownElement(kind);
        const defaultTag = type.method("defaultTag") ?? throw new ArgumentOutOfRangeException("name", "defaultTag");
        return defaultTag.createInvoker<Function<string(List<Any?>)>>()([]);   // runs defaultTag on the class type holds
    }

    public TModel? load<TModel : Model>(int id) => TModel.find(id);           // calls find on the type argument's class
}
```

<!-- example class-values -->
```csharp
// app/Forms.sharp
namespace App;

public class Forms
{
    public TItem make<TItem : Element>(string key) => new TItem(key);
}
```

<!-- example class-values: statements
import App.Element;
import App.Forms;
import App.InputElement;
-->
```csharp
const make = typeof(Forms).method("make") ?? throw new ArgumentOutOfRangeException("name", "make");
make.typeParameters()[0].bound() == typeof(Element);            // true
make.makeGenericMethod([typeof(InputElement)]).createInvoker<Function<Element(Object, List<Any?>)>>();
```

### Creating from a class value

Write `new (type)(…)` to create an object from a `Class<T>`, whose class marks its constructor `required`.

<!-- example guide-class-value -->
```csharp
public class Ticket
{
    public required Ticket(public string number { get; }) {}
}

public class Printer
{
    public Ticket print(Class<Ticket> type) => new (type)("A1");
}
```

- **`new (type)(…)`** creates an object from a class value. The parentheses around `type` mark it as an expression, not a class name. It needs a `required` constructor, as `new Self(…)` does. For a plain PHP class, such as `Class<Model>`, the checker checks the call against that class's own constructor.
- **A class value reflects, and reaches no static.** A static is reached through its class's name, `Element.defaultTag()`, or through a type parameter, `TModel.find(id)` (section 11). The static of a class known only while the code runs is reached through `methods()` and `createInvoker`. `type.defaultTag()` is a compile error.
- **`Class`'s own members are what a class value reaches,** such as `attributes`. Any code may extend `Class<T>`, and `Class`'s own members still win over an extension's.
- **`attributes<TAttribute : Object>()` reads attributes, which are objects,** so `attributes<int>()` is a compile error.
- **A class value's type need not be written.** `const type = …` holds a `Class<Element>`.
- **A property named by a variable has no form.**

<!-- example class-members: statements
Class<Element> type = typeof(FormElement);
string kind = "form";
string key = "signup";
-->
```csharp
type.attributes<Listen>();                       // Class's own method
type.attributes<int>();                          // compile error: int is not an Object
type.defaultTag();                               // compile error: a class value reflects, and calls no static
new (kind)(key);                                 // compile error: kind is a string, not a Class
```

**`new (type)(…)` is pure for a class PHP# constructors build,** as `new T(…)` is (section 29), whichever subclass `type` holds, since a constructor has no effects and is refused where it calls one. A class value that can name a class plain PHP declares, or a PHP# class plain PHP extends, takes the effects of those classes' constructor lines. `createInstance` builds only a class whose construction is pure, as `parse` does, so it is pure, and `typeof(Connection).createInstance([])` is the compile error "`Connection`'s constructor has the effect `Database`, so `createInstance` can't build it.":

<!-- example class-value-effects -->
```csharp
namespace App.Shop;

import Illuminate.Database.Eloquent.Model;
import Sharp.Time.Clock;
import Sharp.Time.Instant;

extern Model.__construct uses none;                                              // `new` takes the constructor's own line, so building a model is pure

public final class Post : Model
{
    public Post() : super() { }
}

public interface Posting { Post post(); }                                        // pure

public class Poster : Posting
{
    public Post post() => new Post();                                            // compiles
}

public final class Draft
{
    public Draft(Clock clock) { clock.now(); }                                   // compile error: Draft.Draft calls Clock.now, which has the effect Clock, and a constructor has no effects
}

public class Order
{
    public required Order(public Instant placedAt { get; }) { }                  // compiles: it stores what it is given
    public static Order place(Clock clock) => new Order(clock.now());            // effect: Clock, as any method has it
}

public interface Maker { Order make(Instant at); }                               // pure

public class ValueMaker : Maker
{
    public ValueMaker(private Class<Order> type) { }
    public Order make(Instant at) => new (this.type)(at);                        // compiles: building an Order has no effect
}

public class Making : Maker
{
    public Order make(Instant at) => typeof(Order).createInstance([at]);         // compiles
}
```

### Attribute data

Call `attributeData` to read an attribute as written without building it.

**`attributeData<TAttribute : Object>()` reads each attribute as written, and builds none.** Each member that has `attributes<TAttribute : Object>()`, `Class<T>`, `Method`, `Property`, `Field`, `Parameter`, `Constant`, `Constructor` and `EnumCase`, has it beside, and it selects the same attributes in declaration order. Each is an `AttributeData`: its `type`, the attribute's class, and its `arguments`, the call of its constructor, one value for each parameter in parameter order, with a named argument at its parameter's place and a left-out parameter's default filled in, so `[Access(level: Level.Edit)]` reads as `[Access(Level.Edit)]` does. Each value is the argument as written, an enum case as the case and `typeof(System)` as the class value. No attribute's constructor runs, so it is pure (section 29), and a build step saves an attribute as data that a later run rebuilds with `createInstance`, which is pure for a PHP# attribute:

<!-- example attributes-as-written -->
```csharp
// app/Access.sharp
namespace App;

[Attribute(Attribute.TARGET_ALL | Attribute.IS_REPEATABLE)]
internal class Access
{
    public Access(public Any? level { get; }) { }
}
```

<!-- example attributes-as-written: statements
public enum Level { case Edit; case View; }
public class System { }
public class Actions
{
    [Access(Level.Edit)]
    [Access(typeof(System))]
    public void publish() { }

    [Access(level: Level.Edit)]
    public void review() { }
}
-->
```csharp
const method = typeof(Actions).method("publish") ?? throw new ArgumentOutOfRangeException("name", "publish");
method.attributes<Access>().count();                                 // 2: built objects, arguments gone
const written = method.attributeData<Access>();
written[0].type == typeof(Access);                                   // true
written[0].arguments == [Level.Edit];                                // true
written[1].arguments == [typeof(System)];                            // true
const access = written[0].type.createInstance(written[0].arguments); // the same Access(Level.Edit), built with no effect
const review = typeof(Actions).method("review") ?? throw new ArgumentOutOfRangeException("name", "review");
review.attributeData<Access>()[0].arguments == [Level.Edit];         // true, the same as for [Access(Level.Edit)]
```

**A class value of a generic class can carry its type arguments or leave them out.** `typeof(PaginatedList<Order>)` is a `Class<PaginatedList<Order>>`, and `new (pages)()` creates a `PaginatedList<Order>`. A `Class<PaginatedList>` leaves them out, so `new` names them, `new (any)<Order>()`, or takes them from its arguments or the declared type its object goes into, as any `new` does (section 11). `new (any)()` that nothing fixes them for is a compile error.

<!-- example generic-class-values -->
```csharp
public class Pages
{
    public PaginatedList<Order> fresh()
    {
        Class<PaginatedList<Order>> pages = typeof(PaginatedList<Order>);
        return new (pages)();                                    // compiles: a PaginatedList<Order>
    }

    public PaginatedList<Order> ofOrders(Class<PaginatedList> any) => new (any)<Order>();   // compiles: a PaginatedList<Order>
    public PaginatedList<Order> declared(Class<PaginatedList> any) => new (any)();         // compiles: the declared type gives Order
    public Any open(Class<PaginatedList> any) => new (any)();                              // compile error: nothing fixes TItem, so write it
}
```

**Two class values are equal when they name the same class with the same type arguments,** so `typeof(Box<Order>) == typeof(Box<Invoice>)` is false:

<!-- example class-value-equality: statements
public class Box<T> { }
public class Invoice { }
Class<Any?> invoices = typeof(Box<Invoice>);
-->
```csharp
typeof(Box<Order>) == typeof(Box<Order>);       // true
typeof(Box<Order>) == invoices;                 // false: the same class with other type arguments
```

### `Self`

Write `Self` for the class a static method was called on, and the class's own name for the declaring class.

**`Self`** means the class a static method was actually called on. It replaces PHP's `static`. PHP's `self` is removed: to mean the declaring class, write its name.

<!-- example self-return: statements
public class Order : DatabaseEntity { public Order(Row row) : super(row) { } }
Any value = 1;
VerifiedUser caller = new VerifiedUser();
-->
```csharp
public abstract class DatabaseEntity
{
    public required DatabaseEntity(Row row) { … }

    internal static Self fromSchema(Any value, VerifiedUser caller)
    {
        Row row = …;
        return new Self(row);
    }
}

const order = Order.fromSchema(value, caller);   // typed as Order
```

`Self` replaces the workaround of passing a class to itself, as in `class Order : Entity<Order>`.

`Self` is written only as a return type, and in bodies as `new Self(…)`, `Self.m()`, `Self.name` and `typeof(Self)`, the class value of the class the method was called on, which replaces PHP's `static::class`. A `Self` parameter is a compile error, because a subclass would accept any parent:

<!-- example self-parameter: members -->
```csharp
public bool same(Self other) { … }   // compile error: Self is a return type only
```

**`Self.name` reads and writes a constant or a static member of the class the code was called on,** so a subclass's own constant answers a call made on the subclass, and plain PHP calling the method on the subclass gets the same answer.

- **A parameter's default runs on the class the call ran on,** so `string table = Self.TABLE` gives a call on the subclass the subclass's `TABLE`.
- **A pattern of `Self.TABLE` tests the value of the class the code was called on,** as `Store.TABLE` tests `Store`'s.
- **A private member is the declaring class's own,** and a subclass has none, so `Self.KEY` on a private `KEY` is a compile error that names `Store.KEY`. A `protected` member is each subclass's.
- **A static method's value keeps its class's type arguments,** so `Counter<int>.bump` and `Self.bump` in `Counter<T>` run `bump` with them, as a call does.
- **A constant's value reads no class a call picks,** so `Self.name` in one is a compile error:

<!-- example self-members -->
```csharp
// app/Tables/Store.sharp
namespace App.Tables;

public class Store
{
    public const string TABLE = "items";
    public const string LABEL = Self.TABLE;                  // compile error: a constant reads no class a call picks
    private const string KEY = "store";
    public static int opened { get; set; } = 0;

    public static string table()
    {
        Self.opened += 1;
        return Self.TABLE;                                   // the TABLE of the class table was called on
    }

    public static string pick(string table = Self.TABLE) => table;   // the TABLE of the class pick was called on
    public static bool holds(string value) => value is Self.TABLE;   // tests the TABLE of the class holds was called on
    public static string key() => Self.KEY;                  // compile error: a subclass has no private KEY: write Store.KEY
}
```

<!-- example self-members -->
```csharp
// app/Tables/OrderStore.sharp
namespace App.Tables;

public class OrderStore : Store
{
    public const string TABLE = "orders";
}
```

<!-- example self-members: statements -->
```php
App\Tables\Store::table();        // "items"
App\Tables\OrderStore::table();   // "orders": plain PHP called it on the subclass
App\Tables\Store::$opened;        // 2
App\Tables\OrderStore::pick();    // "orders"
App\Tables\OrderStore::holds("orders");   // true
```

### `required` constructors

Mark a constructor `required` before you write `new Self(…)` in a class that another can extend.

**`new Self(…)` compiles only when the class's constructor is marked `required`, or no class can extend the class.** `Self` can be any subclass, so every class below it keeps a constructor that `new Self(…)` can call:

- its leading parameters match the parameters of the `required` constructor
- every parameter it adds has a default

<!-- example required-constructors
public abstract class DatabaseEntity { public required DatabaseEntity(Row row) { } }
…
-->
```csharp
// app/Order.sharp
namespace App;

import Sharp.Time.Clock;

public class Order : DatabaseEntity
{
    public Order(Row row, Clock? clock = null) : super(row) { … }   // compiles: new Self(row) can call it
}
```

<!-- example required-constructors -->
```csharp
// app/Invoice.sharp
namespace App;

import Sharp.Time.Clock;

public class Invoice : DatabaseEntity
{
    public Invoice(Row row, Clock clock) : super(row) { … }         // compile error: new Self(row) cannot supply clock
}
```

`required` is optional. A class that never writes `new Self(…)` never writes it.

**A `final` class or a struct needs no `required` constructor for `new Self(…)`.** No class extends it, so `Self` is the class itself, and `new Self(…)` calls its own constructor:

<!-- example final-self -->
```csharp
// app/Voucher.sharp
namespace App;

public final class Voucher
{
    public Voucher(public int cents { get; }) { }
    public Self doubled() => new Self(this.cents * 2);   // compiles: no class extends Voucher
}
```

<!-- example final-self -->
```csharp
// app/Memo.sharp
namespace App;

public class Memo
{
    public Memo(public string text { get; }) { }
    public Self copied() => new Self(this.text);         // compile error: a subclass of Memo may lack a constructor new Self(text) can call
}
```

## 26. Extension methods

To add a method to a type you do not own, declare it in an `extension(…)` block of a static class.

An extension adds methods and properties to an existing type from outside it. Extensions are declared in `extension(...)` blocks inside a static class:

<!-- example extensions -->
```csharp
// app/Shared/Text/TextExtensions.sharp
namespace App.Shared.Text;

import Illuminate.Support.Str;

public static class TextExtensions
{
    extension(string value)
    {
        public string slug() => Str.slug(value);
        public bool isBlank => value.trim().isEmpty();
    }
}
```

<!-- example extensions: statements
string title = "Spring Sale";
-->
```csharp
import App.Shared.Text.TextExtensions;

title.slug();
title.isBlank;
TextExtensions.slug(title);         // the same call, written through the class
```

- **An extension applies only in files that import its class, and in the files of its own namespace.** An extension the file imports, or one its own namespace declares, shadows a default extension of the same name, as a class does (section 23).
- **An extension member named like a member its type, or a class above it, already declares is a compile error where the extension is written,** because it can never run. On a union receiver, such as `Order|string`, it is an error only when every type of the union declares the member, because otherwise the extension runs on the rest:

<!-- example extension-hidden-member -->
```csharp
// app/Billing/OrderNames.sharp
namespace App.Billing;

import App.Order;

public static class OrderNames
{
    extension(Order order)
    {
        public string label() => "order";   // compile error: Order already declares label(), so this extension member never runs
    }
}
```

### Choosing an extension

Give the value the type that declares the extension you mean, since the checker chooses by the type the line shows.

- **An extension is chosen from the type the line shows.** A member a subclass declares never makes an extension a compile error:

<!-- example extension-static-choice: statements
namespace App.Checkout;
import App.Order;
import App.RushOrder;
-->
```csharp
import App.Billing.OrderLabels;     // extension(Order order) { public string caption() => …; }

Order order = new RushOrder();      // RushOrder : Order declares its own caption()
order.caption();                    // compiles: the line shows an Order, so OrderLabels runs
```

- **An extension reaches what code in its own namespace reaches,** so access rules still hold: a `private` member stays out of reach, and an `internal` member of its namespace is in reach.
- **The receiver's type picks among the extensions with one name that apply in a file.** When several fit, the one whose receiver type is the most specific runs, so an extension on `RushOrder` wins over one on `Order` for a `RushOrder`. Two that fit where neither receiver type is inside the other are a compile error:

<!-- example extension-overloads: statements
namespace App.Checkout;
import App.Line;
import App.Money;
List<Line> lines = [new Line()];
Map<string, Money> prices = ["pro": new Money(2900, "USD")];
-->
```csharp
import App.Billing.LineTotals;      // extension(List<Line> lines) { public Money total() => …; }
import App.Billing.PriceTotals;     // extension(Map<string, Money> prices) { public Money total() => …; }

lines.total();                      // compiles: lines is a List<Line>, so LineTotals runs
prices.total();                     // compiles: prices is a Map<string, Money>, so PriceTotals runs
```

- **An extension block can declare type parameters,** so one block serves a receiver of any type argument, `extension<TItem>(List<TItem> items)`, within the type parameters' bounds (section 11). A call infers them from its receiver. A member's own type parameters come after the block's, and a call writes only those:

<!-- example generic-extensions -->
```csharp
// app/Shared/Lists/ListExtensions.sharp
namespace App.Shared.Lists;

import App.DatabaseEntity;

public static class ListExtensions
{
    extension<TItem : Equatable>(List<TItem> items)
    {
        public bool holds(TItem wanted) => items.contains(wanted);
        public List<TOut> mapped<TOut>(Function<TOut(TItem)> map) => items.map(map);
    }

    extension<TEntity : DatabaseEntity>(List<TEntity> rows)
    {
        public int saved => rows.count();
    }
}
```

<!-- example generic-extensions: statements
namespace App.Checkout;
import App.Order;
List<Order> orders = [new Order()];
List<string> names = ["spring"];
-->
```csharp
import App.Shared.Lists.ListExtensions;

orders.holds(new Order());              // compiles: TItem is Order, from orders
orders.mapped<string>(o => "order");    // compiles: a List<string>, the call writes only TOut
orders.saved;                           // compiles: an Order is a DatabaseEntity
names.saved;                            // compile error: string is outside TEntity's bound, so List<string> has no saved
```

- **Each type parameter of an extension block appears in its receiver's type,** because the receiver is the only place a call infers it from:

<!-- example extension-unused-type-parameter -->
```csharp
// app/Shared/Lists/Pairs.sharp
namespace App.Shared.Lists;

public static class Pairs
{
    extension<TItem, TOther>(List<TItem> items)    // compile error: the receiver List<TItem> doesn't use TOther
    {
        public int size() => items.count();
    }
}
```

- **An extension that changes the collection it is called on takes its receiver by `ref`,** as in `extension(ref List<int> counts) { public void bump() => counts.add(1); }`.
- **An extension block whose receiver is a type alone, with no name, declares static members,** called on the type. A member of either kind of block is static when declared `static`, and runs as a static method of its class that takes no receiver. A block with no receiver name holds only static members. A call on the type writes the type arguments that fix the block's type parameters, and static members resolve as instance members do.

The standard library declares each collection's static `parse` this way, in a nameless block of `ListMembers`, `MapMembers` and `SetMembers`:

<!-- example static-extension-calls: statements
namespace App.Checkout;
import App.Order;
import Connection;
Any? held = ["a": [], "b": ["x"]];
Any? rows = [];
-->
```csharp
Map<string, List<string>> targets = Map<string, List<string>>.parse(held).unwrap();    // compiles: reads each [] as the empty Map or List it's declared as
List<Order> orders = List<Order>.parse(rows).unwrap();                                  // compiles: List and Set parse the same way
Map<string, Connection> links = Map<string, Connection>.parse(held).unwrap();           // compile error: Connection's constructor has the effect Database, so parse can't build it. Build it with `new`.
```

<!-- example static-extension-members
namespace App.Shared.Text;
-->
```csharp
// app/Shared/Text/Blanks.sharp
public static class Blanks
{
    extension(string) { public static string blank() => ""; }
}
```

<!-- example static-extension-members
namespace App.Shared.Text;
-->
```csharp
// app/Shared/Text/Echoes.sharp
public static class Echoes
{
    extension(string text) { public static string blank() => text; }                       // compile error: a static member can't read the receiver `text`; drop the name for static members
}
```

<!-- example static-extension-members: statements
namespace App.Checkout;
-->
```csharp
import App.Shared.Text.Blanks;

string.blank();         // compiles: any extension block can hold static members
```

## 27. PHP# files

Name a PHP# file `.sharp`, and a view `.sharphtml`.

A file's extension marks it as PHP#. The engine, Composer's autoloader, editors and the checker all choose the grammar from the filename.

A PHP# file has no PHP tags, so `<?php`, `<?`, `<?=` and `?>` are compile errors. Its first line is code, after the byte order mark an editor may save, or a program's `#!` line:

<!-- example file-header -->
```csharp
namespace App.Tenant.Store;

import App.Shop.Records.Entities.DatabaseEntity;
```

The extension is **`.sharp`**, as in `StoreService.sharp`.

**A `.sharp` file that declares a type declares one, named like the file, case included.** Every type, events and interfaces included, sits at file level in the namespace its folder names (section 5), so a reader finds a type by its namespace and its file. A second type in a file is a compile error, and so is a `partial` class, because a class lives in one file. An `extern` declaration file (section 29) and a `Module.sharp` file (section 32) hold no type, so the rule doesn't cover them:

<!-- example one-type-per-file -->
```csharp
// app/Tenant/Store/StoreService.sharp
namespace App.Tenant.Store;

public class StoreService { … }       // compiles: StoreService.sharp declares StoreService
public class StoreHelper { … }        // compile error: move StoreHelper to StoreHelper.sharp
```

Plain PHP files keep `.php` and `<?php`, and the two call each other freely. Composer's autoloader tries `.sharp` after `.php`.

### Programs and `main`

Declare `main` on a class to run its file with `sharp run`.

**A `.sharp` file whose class declares `main` runs as a program.** `sharp run` runs it by its path, as in `sharp run app/Console/Import.sharp data.csv`, or through its `#!` line, as in `./app/Console/Import.sharp data.csv`:

<!-- example program -->
```csharp
#!/usr/bin/env php
namespace App.Console;

import Sharp.System.Environment;
import Sharp.System.ExitCode;

public class Import
{
    private Environment environment;

    public Import(Environment environment)
    {
        this.environment = environment;
    }

    public ExitCode main()
    {
        if (this.environment.arguments().count() < 2) {
            return new ExitCode(64);          // sysexits' EX_USAGE: bad arguments
        }

        return ExitCode.success;
    }
}
```

- `main` is `public void main()`, `public ExitCode main()` or `public Result<ExitCode, TError> main()`, or, for a web front controller, `public void main(HttpContext context)`, and any other `main` is a compile error. Under php-http, the request is `context.request`, the response is written only through `context.response`, and printing goes to the server's log. A throw that escapes `main`, a fatal error or the memory budget answers 500 with problem details and none of the request's headers, unless the response was already flushed. A throw that escapes `main` is first logged through the app's `Logger`, at the error level with the message "An unhandled exception has occurred while executing the request." and the request's `method` and `path` as fields, inside the request's scope. A `BadHttpRequestException` that escapes `main` is the request's fault, not the app's: php-http answers it with its `status`, a 4xx, and problem details whose `title` is its message, and logs nothing. `context.response.onCompleted(callback)` keeps an `async` callback for this request. Once the client has the whole response, php-http awaits each callback, the newest first, one added by a callback next, inside the request's scope. A callback that throws is logged as a throw that escapes `main` is, the next still runs, and the client keeps its response. After a throw that escapes `main`, the client gets the answer to it and then the callbacks run. `Process.exit`, a fatal error or the request's time limit ends the request, and no further callback runs. A client that is gone stops the request at its next flush as a `timeout` stops a call, so its `finally` blocks run and its `using` values are disposed, and then its callbacks run. `context.request.host` is the host the client named, the `Host` header or HTTP/2's `:authority`, without its port, and `context.endpoint` is the `Endpoint` the request matched, the `RoutePath` whose `pattern` is the route's template, set by `Routes` before the route's handler runs, and null until a route matches, so a group's filter reads it after its `next` returns. `routes.mcp(path, tools)` serves each method of `tools` marked `[McpTool("what it does")]`, its own and those it inherits, as an MCP server's tool, over JSON-RPC 2.0 on the Streamable HTTP transport with no session. A tool's name is the attribute's `name`, as in `[McpTool("Reads one swipe.", name: "swipe.get")]`, or else its method's. A name that isn't 1 to 128 of the characters A-Z, a-z, 0-9, `_`, `-` and `.`, two tools of one name, and a tool that takes a struct JSON doesn't write as an object are compile errors. `tools/list` gives each tool's name, its description, the JSON Schema of the one struct it takes as its `inputSchema`, and, when it gives a struct with fields, that struct's as its `outputSchema`. `tools/call` reads the arguments as the struct the tool takes, or answers the error -32602 with the struct's problems, then calls the method directly and awaits an `async` one. A struct with fields is answered as `structuredContent` and as the same JSON in text content, and any other result as text content alone. A `Result.Ok` is answered as its value. A `Result.Err` is answered as its error's `message`, and a throw as "An error occurred invoking '<name>'.", both with `isError` true, and the app's `Logger` gets the exception. A schema describes the JSON that `Json.encode` writes, so a struct backed by a value has its backing type's schema, and a type that holds itself is a `$ref` to where it first stands. `mago compile` writes each class's tools into the generation's registry, and the call of `routes.mcp` has the effects of every tool it serves.
- When PHP runs the file as its script, the CLI's script, a server's script or `auto_prepend_file`, the engine builds the class through the container, as it builds a class that declares an `on` method, with no module binding, and calls `main`. Before it builds the class, the engine loads the project's Composer autoloader.
- `ExitCode`, in `Sharp.System`, is the status a program ends with. `new ExitCode(code)` throws `ArgumentException` for a code outside 0 to 255, and `ExitCode.success` is 0 and `ExitCode.failure` is 1.
- A `void` `main` returns to PHP, as a web front controller that names the `.sharp` file as the server's script does, and as a prepend does, so a script exits 0.

<!-- example web-front-controller
import Sharp.IO.Console;
import Sharp.Net.Url;

public static class Orders
{
    internal static string describe(Any? id) => id is string text ? `order ${text}` : "no order";

    public static string field() => "id";
}
-->
```csharp
import Sharp.Net.HttpContext;

public class Front
{
    public void main(HttpContext context)   // compiles
    {
        const id = Url.parse(context.request.url).unwrap().queryValues().get(Orders.field());
        context.response.status(200);
        context.response.header("Content-Type", "text/plain");
        context.response.write(Orders.describe(id));
    }
}

public class Report
{
    public void main(HttpContext context, Console console) { }   // compile error: A class's `main` runs it as a program: …
}
```

### Responses and request cookies

Write a response with `context.response.write`, and read a request's cookies from `context.request`.

**A response body is bytes.** `context.response.write(content)` takes a `string`, a `Component` or `Bytes`: a `string` goes out as its UTF-8 bytes, `Bytes` go out as they are, so a ZIP, a PDF or an image arrives unchanged, and a `Component` sets `content-type: text/html; charset=utf-8` and writes its markup. A plain PHP string that crosses into a `Bytes` place keeps its bytes (section 18), so a plain PHP library's output reaches the client as it is. `HttpResponseFeature.write(Bytes data)` is the feature's one write, as ASP.NET Core's `IHttpResponseBodyFeature` writes bytes: `SystemHttpResponseFeature` sends them, and `Sharp.Testing.FakeHttpResponseFeature` keeps them as `Bytes`, which `TestServer` gives as the `HttpResponse`'s body.

A web front controller reads a request's cookies through `context.request.cookies`, writes a cookie with `context.response.cookie`, which sends it Secure, HttpOnly and SameSite=Lax on Path=/ unless a `CookieOptions` says otherwise, and keeps each visitor's values across requests in the `Session` that `Sessions.of(context)` gives, which the app's `Cache` holds for the `idleTimeout` of the `SessionOptions` that `new Sessions(cache, random, options)` takes, 20 minutes by default, after its last write:

<!-- example web-session -->
```csharp
// app/Module.sharp
namespace App;

import Sharp.Data.Cache;
import Sharp.Data.SystemCache;
import Sharp.Net.Sessions;
import Sharp.Random;
import Sharp.System.Environment;

module
{
    singleton Cache(Environment environment) = new SystemCache(environment.require("SESSION_CACHE"));
    singleton Sessions(Cache cache, Random random) = new Sessions(cache, random);   // compiles
}
```

<!-- example web-session -->
```csharp
// app/Cart.sharp
namespace App;

import Sharp.Net.CookieOptions;
import Sharp.Net.HttpContext;
import Sharp.Net.Sessions;
import Sharp.Time.Duration;

public class Cart
{
    public Cart(private Sessions sessions) { }

    public async void main(HttpContext context)   // compiles
    {
        const visitor = context.request.cookies["visitor"] ?? "guest";
        context.response.cookie("visitor", visitor, new CookieOptions(maxAge: Duration.ofDays(30)));
        const session = await this.sessions.of(context);
        await session.set("cart", "3".toBytes());
        context.response.write(`${visitor} has ${session.get("cart")?.toText() ?? "0"} items`);
    }
}
```

### Signing in

Bind `Authentication` in a module, and call `signIn`, `user` and `signOut` on it.

A web front controller signs a visitor in through `Authentication`, which a module binds `singleton Authentication(Clock clock) = new Authentication(clock)`, beside `Sessions`. `signIn(context, user)` sends the cookie `.Sharp.Auth`, which holds the user, when the sign-in was issued and when it ends, and whether it persists, stored encrypted under `SHARP_KEYS` as a `Secret` field is. `user(context)` gives the signed-in user, or null for a request with no cookie, a cookie the key ring did not encrypt or cannot decrypt, or a sign-in that has ended. `signOut(context)` deletes the cookie, and `required` is a route group's filter that answers 401 to a request with no user, as `routes.group("/account", this.authentication.required, …)` takes it.

An app sets how long a sign-in and a session last, and offers "Remember me", through three structs in `Sharp.Net`, with ASP.NET Core's names and defaults. `AuthenticationOptions` is the second argument of `new Authentication(clock, options)`: its `expireTimeSpan` is how long a sign-in lasts, 14 days by default, and with `slidingExpiration`, true by default, `user` signs the visitor in again for the same span, with the same persistence, once more than half of the span is gone. `SessionOptions` is the third argument of `new Sessions(cache, random, options)`: its `idleTimeout` is how long a session keeps its values after its last write, 20 minutes by default. `AuthenticationProperties` is the third argument of `signIn(context, user, properties)`: a sign-in with `isPersistent` true sends a cookie that outlives the browser session, up to its end, and one without it, the default, sends a browser-session cookie, with no `Max-Age` and no `Expires`. A sign-in ends at the `expiresUtc` of its properties, or the `expireTimeSpan` after it when that is null.

<!-- example web-sign-in -->
```csharp
// app/Module.sharp
namespace App;

import Sharp.Data.Cache;
import Sharp.Data.SystemCache;
import Sharp.Net.Authentication;
import Sharp.Net.AuthenticationOptions;
import Sharp.Net.SessionOptions;
import Sharp.Net.Sessions;
import Sharp.Random;
import Sharp.System.Environment;
import Sharp.Time.Clock;
import Sharp.Time.Duration;

module
{
    singleton Cache(Environment environment) = new SystemCache(environment.require("SESSION_CACHE"));
    singleton Authentication(Clock clock) = new Authentication(clock, new AuthenticationOptions(
        expireTimeSpan: Duration.ofMinutes(720),
        slidingExpiration: true,
    ));   // compiles
    singleton Sessions(Cache cache, Random random) = new Sessions(cache, random, new SessionOptions(
        idleTimeout: Duration.ofMinutes(720),
    ));   // compiles
}
```

<!-- example web-sign-in -->
```csharp
// app/SignInForm.sharp
namespace App;

public struct SignInForm
{
    public SignInForm(
        public string user { get; },
        public bool rememberMe { get; } = false,
    ) {}
}
```

<!-- example web-sign-in -->
```csharp
// app/SignIn.sharp
namespace App;

import Sharp.Net.Authentication;
import Sharp.Net.AuthenticationProperties;
import Sharp.Net.Form;
import Sharp.Net.HttpContext;
import Sharp.Time.Clock;
import Sharp.Time.Duration;

public class SignIn
{
    public SignIn(private Authentication authentication, private Clock clock) { }

    public void main(HttpContext context)   // compiles
    {
        const form = Form.parse<SignInForm>(context.request).unwrap();
        this.authentication.signIn(context, form.user, new AuthenticationProperties(
            isPersistent: form.rememberMe,
            expiresUtc: form.rememberMe ? this.clock.now().plus(Duration.ofDays(90)) : null,
        ));
    }
}
```

An app signs in a second kind of user with its own cookie through a second `Authentication` whose `AuthenticationOptions.cookieName` names it, `.Sharp.Auth` by default. Each `Authentication` reads, writes and deletes only its own cookie, so signing an admin out leaves the user signed in.

### Sign-in tokens and rate limits

Implement `SecurityStamps` to end a sign-in when a user's credentials change.

<!-- example guide-security-stamps -->
```csharp
import Sharp.Data.Database;
import Sharp.Net.SecurityStamps;

public effect class UserStamps : SecurityStamps
{
    public UserStamps(private Database database) {}

    public override async string? stamp(string user) =>
        await this.database.scalar("SELECT security_stamp FROM users WHERE id = ?", [user]) as string;
}
```

A sign-in can end when the user's credentials change, through `SecurityStamps`, in `Sharp.Net`, an effect whose `async stamp(user)` the app implements, over its database as any other lookup, to give each user's security stamp, a value it changes whenever the user's password changes, or null for a user that no longer exists. `new Authentication(clock, options, stamps)` takes it, and `signIn(context, user, properties, stamp: …)` puts the user's stamp in the cookie. Once `AuthenticationOptions.validationInterval`, 30 minutes by default, has passed since the cookie's last check, `user(context)` compares the cookie's stamp with the user's own: a different one, or none, reads as no user and deletes the cookie, and an equal one rewrites the cookie with the new check's time. An `Authentication` with no `SecurityStamps` never checks, and a `signIn` with a `stamp` on it throws `ArgumentException` naming `stamp`.

#### Purpose tokens and bearer tokens

Write `generate` to make the token of a link, and `validate` to check it when it comes back.

<!-- example guide-purpose-token -->
```csharp
import Sharp.Net.TokenProvider;

public class PasswordReset
{
    public PasswordReset(private TokenProvider tokens) {}

    public string link(string user, string stamp) =>
        `/reset?token=${this.tokens.generate("ResetPassword", user, stamp)}`;

    public bool accepts(string token, string user, string stamp) =>
        this.tokens.validate("ResetPassword", token, user, stamp);
}
```

A password reset link or an email confirmation carries a purpose token from `TokenProvider`, in `Sharp.Net`, which a module binds `singleton TokenProvider(Clock clock) = new TokenProvider(clock)`. `generate(purpose, user, stamp)` protects the four values and the time it was made through `ProtectedCookie`, and `validate(purpose, token, user, stamp)` is true only while the token is younger than `tokenLifespan`, one day by default, and its purpose, user and stamp all match, so a link stops working once the user's stamp changes, as a password reset changes it.

An API client signs in with bearer tokens through `BearerTokens`, in `Sharp.Net`, which a module binds `singleton BearerTokens(Clock clock, SecurityStamps stamps) = new BearerTokens(clock, stamps)`. `issue(user, stamp)` gives an `AccessTokenResponse`: `tokenType` "Bearer", `accessToken`, valid for `expiresIn` seconds, one hour by default, and `refreshToken`, valid for 14 days. `user(context)` gives the user of the request's `Authorization: Bearer <accessToken>` header, or null for no header, an expired token, a refresh token, or a token whose stamp is no longer the user's. `refresh(refreshToken)` gives a new pair for a refresh token that is still valid, and null for any other. `required` is a route group's filter, named as `Authentication.required` is, that answers 401 with `WWW-Authenticate: Bearer` to a request with no user.

```text
new Authentication(clock, new AuthenticationOptions(cookieName: ".Sharp.Admin"), stamps)    // an admin's own cookie, checked against its stamp
const link = `/reset?token=${this.tokens.generate("ResetPassword", user, stamp)}`;    // tokens.validate("ResetPassword", token, user, stamp)
routes.group("/api", this.bearer.required, …)    // answers 401 with WWW-Authenticate: Bearer to a request with no token
```

A route group or a handler asks what a signed-in user may do through `Authorization`, which a module binds `singleton Authorization(Authentication authentication) = new Authorization(authentication)`, beside `Authentication`. A policy is a function the app writes that takes the user, as `bool admins(string user)`, and it may read data, as who the admins are. The app passes the function itself, so a policy that doesn't exist is a compile error. `requires(context, next, policy)` is called from a filter method of the app's own, as `authentication.required` is a route group's filter: it answers 401 to a request with no user, 403 to a user the policy refuses, and runs `next` for the rest. `allows(context, policy, resource)` is whether the request has a user that a policy taking the user and `resource` lets act on it, and a handler returns `HttpResponse.statusCode(403)` when it is false.

```text
routes.group("/admin", this.adminsOnly, …)    // adminsOnly(context, next) => await this.authorization.requires(context, next, this.policies.admins)
if (!await this.authorization.allows(context, this.policies.owns, order)) { return HttpResponse.statusCode(403); }
```

A web front controller limits how often a client calls a route group through `RateLimits`, which a module binds `singleton RateLimits = new SystemRateLimits()`. `limits.limit(context, next, key, permits, window)` is a group's filter, called from a filter method of the app's own: it runs `next` while `key` has permits left in its window, which starts at the key's first request, and else answers 429 as problem details with `Retry-After`, the time until the window ends in whole seconds, rounded up. `SystemRateLimits` counts in php-http's process, so one limit holds across every worker thread, which a singleton in PHP# code does not, as each worker thread builds its own. The app names the key, so a group's key carries its own prefix, and `context.request.remoteAddress` is the TCP peer's address, with no forwarded header read. A test passes `Sharp.Testing.FakeRateLimits`, which counts against a time it holds and the test advances. `limits.reset(key)` clears the key's count, so its next request starts a new window with every permit, as an app does once a sign-in the key limits succeeds. `limits.take(key, permits, window, permitCount)` spends `permitCount` permits, 1 by default, as ASP.NET Core's `AttemptAcquire(permitCount)` does: with `permitCount: 0` it spends none, and gives null while the key has a permit left and the wait while it has none, so a form can show "try again in N minutes" before it counts an attempt. A `permitCount` below 0 or above `permits` throws `ArgumentException`.

<!-- example rate-limit-filter: members in Front
import Sharp.Async;
import Sharp.Net.HttpContext;
import Sharp.Net.HttpResponse;
import Sharp.Net.RateLimits;
import Sharp.Time.Duration;
public Front(private RateLimits limits) { }
-->
```csharp
public async HttpResponse signIn(HttpContext context, Function<Async<HttpResponse>(HttpContext)> next)
    => await this.limits.limit(context, next, `sign-in:${context.request.remoteAddress}`, 5, Duration.ofMinutes(1));
```

### Signed links, app cookies and languages

Use `SignedLinks` for a link that must not be changed or outlive its time.

A web app signs a link and refuses a link that was changed or has expired through `SignedLinks`, in `Sharp.Net`, which a module binds `singleton SignedLinks(Clock clock) = new SignedLinks(clock)`, as it binds `Authentication`. `links.path(paths.order, route, Duration.ofMinutes(5))` gives the path of `route` as `RoutePath.path` builds it, with one more query field, `signature`, which holds the path with its query and the second the link expires, stored encrypted under `SHARP_KEYS` as a `Secret` field is, so a link signed under an older key of the ring still opens after a new key is put first. `links.required` is a route group's filter, named as `Authentication.required` is: it answers 403 as problem details to a request with no `signature`, one the key ring does not decrypt, one whose path or query, the `signature` field left out, differs from the signed one, and one whose expiry has passed, and runs `next` for any other. Every signed link expires, since a link that never does can't be revoked short of rotating the ring. A test binds `Sharp.Testing.FakeClock` as the `Clock`, and advances it.

An app keeps its own values in a cookie that the key ring encrypts through `ProtectedCookie`, in `Sharp.Net`, the class `Sessions` and `Authentication` use: `protect(value)` gives the cookie's value for a struct whose every field is a `Secret`, and `unprotect<T>(cookie)` gives the struct, or null for a value the key ring did not encrypt as a `T`, so each struct is its own purpose, and any other `T` is a compile error that names the field.

<!-- example protected-cookie -->
```csharp
// app/DraftCookie.sharp
namespace App;

import Sharp.Security.Secret;

internal struct DraftCookie
{
    internal DraftCookie(
        internal Secret<string> draft { get; },
    ) {}
}
```

<!-- example protected-cookie -->
```csharp
// app/Drafts.sharp
namespace App;

import Sharp.IO.Console;
import Sharp.Net.ProtectedCookie;
import Sharp.Security.Secret;

public class Drafts
{
    public Drafts(private Console console) { }

    public void main()
    {
        const cookie = ProtectedCookie.protect(new DraftCookie(new Secret<string>("my draft")));   // compiles
        this.console.writeLine(ProtectedCookie.unprotect<DraftCookie>(cookie)?.draft.value ?? "none");   // compiles
    }
}
```

A web app shows its text in the request's language through `Localizer`, in `Sharp.Globalization`. Each culture has one JSON file, `<folder>/<culture>.json`, that holds a `Map<string, string>` of message keys to ICU messages, and `Localizer.read(files, folder, cultures, fallback)` reads them all with `files.read`, so a module binds it `singleton Localizer(Files files) = Localizer.read(files, "lang", ["en", "fr"], "en");` and the files are read once as the module builds it, a path relative to the server's working directory. A culture whose file doesn't exist throws a `IOException` that names its path. `localizer.culture(request)` gives the culture of `cultures` that the request's `Accept-Language` header asks for first, each tag ordered by its `q` quality and then by its place in the header, matched as PHP's `locale_lookup` matches (`fr-BE` asks for `fr`, and `fr-CH` for `fr_CH` when `cultures` holds it), and spelled as `cultures` spells it. A request with no header, or with no tag that matches, gets `fallback`. `HttpRequest.headers` is an `HttpHeaders`, read by name in any case through `headers["accept-language"]`, so a request finds the header however it was written, and two header names that differ only in case throw `ArgumentException`. `localizer.text(culture, key, arguments)` formats the message `key` of `culture` in ICU's message syntax, so `{count, plural, one {# order} other {# orders}}` and `{name}` take their values from `arguments`, a `Map<string, Any?>`. A key `culture` has no message for takes the message of `fallback`. A key in neither throws an `ArgumentOutOfRangeException` for `key` that names the key and both cultures, and a message ICU can't format throws a `ArgumentException` that names the key.

A test sends a request through the app's own routes with no server through `TestServer<TFront>`, in `Sharp.Testing`. It builds the web front controller `TFront` through the container, as php-http does, so a test file's module supplies its services (section 32), and runs its `main` with an `HttpContext` whose response is kept in memory instead of sent. `get(url)` sends a GET of a path such as `/health`, which names it on `localhost`, or of a whole URL, and `send(request)` sends any `HttpRequest`. Both give the `HttpResponse` the app answered: its status, 200 until the app sets one, each header under its lowercase name, and its body. The app writes through the same `HttpResponseWriter` it has under php-http, whose calls go to an `HttpResponseFeature`, `SystemHttpResponseFeature` under php-http and `Sharp.Testing.FakeHttpResponseFeature` under `TestServer`, so a cookie is the header `set-cookie` in both. `send` returns after the callbacks `onCompleted` kept ran.

<!-- example test-server: members in Front
import Sharp.Net.HttpContext;
import Sharp.Testing.TestServer;
-->
```csharp
public void main(HttpContext context)
{
    context.response.write("ok");
}

public string health() => new TestServer<Front>().get("/health").body.toText();
```

### Exit codes and console commands

Return an exit code from `main`: 0 for success and 1 for a failure you report.

**Each way a program ends exits with its own code, so a failed program never exits 0,** after Rust's `Termination`: 0 is success, 1 is a failure the program returns, and 101 is a bug.

| The program | Exits with |
|---|---|
| A `void` `main` returns | 0 |
| An `ExitCode` `main` returns `code` | that code: `ExitCode.success` 0, `ExitCode.failure` 1, `new ExitCode(64)` 64 |
| A `Result` `main` returns `Ok(code)` | that code |
| A `Result` `main` returns `Err(error)` | 1, after it writes `Error: ` and `error.message` to standard error |
| A throw escapes `main` | 101, after the exception handler plain PHP installed runs, or, with none, after it writes `error: ` with the exception's type and message, then `  at ` with the file and line of the program's own code it came from, outside `vendor/`, to standard error, and its stack trace only when `SHARP_BACKTRACE` is `1` |
| The engine stops it, for memory or a time limit | 101 |
| `process.exit(code)` runs | that code, at once |
| A signal kills it | 128 plus the signal, as the shell reports it |

A program whose failure is expected returns a `Result` (section 31):

<!-- example program-result -->
```csharp
// app/Console/ImportError.sharp
namespace App.Console;

public class ImportError : Error
{
    public ImportError(public string message { get; }) { }
}
```

<!-- example program-result -->
```csharp
// app/Console/RowReader.sharp
namespace App.Console;

public class RowReader
{
    public Result<List<string>, ImportError> read(string path)
        => path.isEmpty() ? Result.Err(new ImportError("file missing")) : Result.Ok([path]);
}
```

<!-- example program-result -->
```csharp
// app/Console/RowStore.sharp
namespace App.Console;

public class RowStore
{
    public void save(List<string> rows) { }
}
```

<!-- example program-result -->
```csharp
// app/Console/Load.sharp
namespace App.Console;

import Sharp.System.Environment;
import Sharp.System.ExitCode;

public class Load
{
    private RowReader reader = new RowReader();
    private RowStore store = new RowStore();

    public Load(private Environment environment) { }

    public Result<ExitCode, ImportError> main()
    {
        const rows = try this.reader.read(this.environment.arguments()[1]);   // an Err writes "Error: file missing" and exits 1
        this.store.save(rows);
        return Result.Ok(ExitCode.success);
    }
}
```

<!-- example program-int-main: members -->
```csharp
public int main() { return 0; }          // compile error: main returns void, ExitCode or Result<ExitCode, TError>
```

A program maps its console commands with `Sharp.System.Commands`, as System.CommandLine does. A command's handler takes a struct, and the program's options are read into its constructor's parameters: `--dry-run` binds `dryRun`, and a parameter the line leaves out takes its default. `sharp run app.sharp orders:prune --days 7 --dry-run` calls `prune(new PruneOptions(7, true))` and exits with the `ExitCode` it returns. A parameter marked `[Argument]` takes its value by position, without `--`. The last `[Argument]` can be a `List<string>`, and it takes every remaining value: in `rulebook check a.ts b.ts --staged`, `paths` is `["a.ts", "b.ts"]` and `staged` is `true`. A list with no default needs one value at least, and help prints it as `<paths>...`. With a default, as `= []`, it may get none, and help prints `[<paths>...]`. `add` throws `ArgumentException` for a list before another argument, and for a list of anything but strings. `run` calls the handler, awaits it when it is `async`, and returns its `ExitCode`, so `main` returns what `run` gives, and a test reads it. `--help` lists the commands, and `orders:prune --help` lists that command's options. An unknown command, an unknown option or a value an option can't read writes its problem to standard error and exits 1.

<!-- example program-commands -->
```csharp
// app/Console/PruneOptions.sharp
namespace App.Console;

internal struct PruneOptions
{
    public PruneOptions(public int days { get; } = 30, public bool dryRun { get; } = false) { }
}
```

<!-- example program-commands -->
```csharp
// app/Console/OrderPruner.sharp
namespace App.Console;

import Sharp.System.ExitCode;

internal class OrderPruner
{
    public ExitCode prune(PruneOptions options) => options.dryRun ? ExitCode.success : ExitCode.failure;
}
```

<!-- example program-commands -->
```csharp
// app/Console/OrdersCommands.sharp
namespace App.Console;

import Sharp.IO.Console;
import Sharp.System.Commands;
import Sharp.System.Environment;
import Sharp.System.ExitCode;

public class OrdersCommands
{
    private OrderPruner orders = new OrderPruner();

    public OrdersCommands(private Environment environment, private Console console) { }

    public ExitCode main()
        => new Commands(this.environment, this.console)
            .add("orders:prune", "Deletes orders older than --days days.", this.orders.prune)
            .run();
}
```

### `Position`

Write `Position.current()` for the file, folder or line that code is written on.

<!-- example guide-position -->
```csharp
public class Folders
{
    public string stubs() => Position.current().directory + "/stubs";
}
```

- A file that `include` or the autoloader loads only declares its class.
- A `#!` line is allowed as a `.sharp` file's first line only, and is skipped. A `#!` anywhere else is a compile error.
- The program reads its arguments from `Environment.arguments()`, and exits from elsewhere with `Process.exit`.

**`Position` says where code sits in its source.** PHP's magic constants `__DIR__`, `__FILE__`, `__LINE__`, `__FUNCTION__`, `__METHOD__`, `__NAMESPACE__` and `__CLASS__` are removed, along with every other `__Something__` form. `Position` is a standard-library type, imported by default (section 23). It has `file`, `directory`, `line`, `column` and `function`. `function` is the fully qualified dotted name, as in `App.Reports.logSlow`, because a short name is ambiguous across namespaces.

<!-- example position: statements -->
```csharp
namespace App;

import Illuminate.Support.Facades.Log;
import App.Store.Order;

public class Reports
{
    public string stubsFolder()
    {
        const stubs = Position.current().directory + "/stubs";   // the folder that holds this .sharp file
        return stubs;
    }

    public static void logSlow(string message, Position caller = Position.current())
    {
        Log.warning(message, ["file": caller.file, "line": caller.line, "function": caller.function]);
    }

    public static void logLine(string message, int line = Position.current().line) { }   // compiles: the caller's line
    public static void logNext(string message, int next = Position.current().line + 1) { }   // compile error: computed from the position

    public void run()
    {
        Reports.logSlow("slow query");                           // logs this call's own file and line, and "App.Reports.run"
        const log = Reports.logSlow;
        log("slow query");                                       // logs where logSlow declares caller, and "App.Reports.logSlow"
    }
}

const here = __FILE__;                                           // parse error
Log.info("charged", ["class": typeof(Order)]);                   // compiles: replaces __CLASS__
```

- `Position.current()` in a body gives the position where it is written.
- As a parameter's default, `Position.current()` gives the caller's position.
- A call through a function value gives the position of the parameter's declaration, because the compile fills the default with the caller's position only at a direct call, where it sees the function called.
- The parameter takes the whole position, or one field of it, as `int line = Position.current().line`. A default that computes from it, as `int next = Position.current().line + 1`, is a compile error.

### Compiling a project

Run `sharp build`. It checks the whole project, and no `.sharp` file runs until it passes.

```sh
sharp build
```

**A `.sharp` file runs only after the checker accepts it.** A type error stops it from running. A comment is text in every file Mago reads, `.sharp` and `.php` alike, so no comment hides an issue. **PHP# has no warnings.** Every check of PHP# code is a compile error. It errs only on what this page defines, so a newer compiler refuses code that built only when this page changes (section 21). A check an extension adds keeps the level the extension gives it, and a plain PHP file's issues keep theirs. A project turns a rule off in its `mago.toml`. `mago.toml`'s `ignore` or the baseline can hide a plain PHP file's warning, never one of the language's errors. They can hide an error of an extension host's rule, whose code names its host, as `acme/no-raw-sql`.

<!-- example a-comment-hides-no-error: members -->
```csharp
// @mago-expect analysis:invalid-return-statement
public int total() => "one";                                    // compile error: a comment hides no error
```

**`vendor/bin/sharp build` compiles the project.** It checks every `.sharp` file, vendor packages included, and proves every law they state (section 28).

- **A `.sharp` file that isn't compiled, or is out of date, is refused,** and the refusal names the fix:

```text
app/Orders/Order.sharp isn't compiled. Run vendor/bin/sharp build.
app/Orders/Order.sharp is out of date (app/Shared/Money.sharp changed). Run vendor/bin/sharp build.
app/Orders/Order.sharp was compiled for a different PHP# engine. Install the mago-sharp release that matches this engine.
```

- php-http runs the newest generation in `.sharp/generations/`. For each next one a compile publishes, it starts new workers on it, sends them every new connection once each has started, and lets the old workers finish their connections. A request that loads a file the compile refused gets that file's refusal, as the CLI does. It never compares a running build with its sources.
- When opcache has no room left until it restarts, as after many saves that each rewrite a large plain PHP file, php-http also moves to a new worker process, once the switch has finished: the new worker starts on the newest generation with an empty opcache, takes the same socket, and the old one finishes its connections. The process php-http started as holds the socket and serves nothing: it starts each worker, passes each stop signal on, and exits with the newest one's code. A worker whose first process is gone stops as at SIGTERM. What the server holds in memory, such as rate limit counts, starts again.
- Each worker's app builds the singletons its front controller reaches when it starts, before the worker serves a request on it, so a service that fails to build fails the worker's start. php-http prints `Now listening on:` once every worker has run its start.
- **An edit that keeps a file's declarations keeps every file that reads it current.** A compiled file names the hash of its file's declarations: each type's and member's name and signature, a method's without its body. A file that reads another `.sharp` file of the project, through its declarations as `typeof(Money)` does or by calling its methods as `money.amount()` does, records that hash beside the other file's stamp. After an edit of a method body, the engine runs it while the other file's compiled file names the hash it recorded, reading that compiled file's header and never the edited source, and the next compile leaves its compiled file as it is, unless a return or an effect it took from the edited body changed. The edited file itself is out of date until it compiles. A file keeps the stamp of each plain PHP file and each file in `vendor/` it reads, of each source its laws reach, and of a `.sharp` file that states an `extern` line or declares an event or a struct, so any change to one makes it out of date.
- **A deploy runs `sharp publish --container`, which builds the app's container image with no Dockerfile and no Docker, so the server compiles nothing when it runs the platform it was published on:**

```text
sharp publish --container --registry ghcr.io/acme --tag 1.4.0
```

- **`vendor/bin/sharp publish` compiles as `vendor/bin/sharp build` does, and keeps only what the runtime reads.** When every file is accepted, it leaves `.sharp/` holding `autoload.php`, `classes.php`, `exports.php`, the newest generation's ref and one pack per store with only the objects that generation reaches, and exits 0. When any file is refused, it prints the refusals as `sharp build` does, exits 1 and deletes nothing. `composer install --no-dev` then drops `mago-sharp`, which an app requires in `require-dev`.

### Compiling again in development

Run `sharp build` again after an edit. It compiles only the files the edit changes.

```sh
sharp build
```

- **A compile with nothing to do returns at once.** A compile keeps `inputs.json`, in its folder of `.sharp/runs`, a record of everything it read and wrote and of what it printed: each `.php` and `.sharp` file under the configured paths, includes and patches with its real path, but for the folders the configuration excludes and the plain PHP files of the vendor folder, which `composer.lock`, Composer's `installed.json` and its autoload maps stand for, every `composer.json` the loader reads, Composer's `installed.json` and its autoload maps in `vendor/composer`, the baseline, the configuration, the checker build, and each file it wrote. The next compile checks the record before it analyzes anything, and when nothing in it changed, it prints the same outcome, a refused file's errors included, exits as the compile did, and stops. A project copied or moved with its `.sharp` folder has nothing to do in its new folder when nothing in it changed, since the record names each file by its path in the project. A file whose size, times, inode or device changed is hashed. On a filesystem whose change time records every write, as APFS, ext4 and most others do, that sees a rewrite that keeps the size and sets the time back. On FAT and exFAT, and on a system other than macOS and Linux, the compile hashes every file. A compile that warns keeps no record, so the next one prints the same warnings. A law that isn't proven is a refused file's error like any other, since its heartbeats fix how its proof ends, so the record keeps it. A compile whose law checker couldn't be installed, or whose law a generated module refused, keeps no record, so the next one checks that law again. A project with an extension host enabled records each file and environment variable its hosts read, and a compile whose recorded files and variables are all unchanged runs no hook. A host's hooks give the same answer from the same files, variables and codebase. The compile for the hosts keeps the same record in its own folder, whatever it logs, since the run that follows it reports what the project's files hold.
- **A compile lowers again only the files an edit changes.** A `.sharp` file keeps its compiled file while its key holds: its source, and the declarations, inferred returns, sets of names, library forms and effects its check read. `compiled.bin`, beside that record, keeps what each file read, so the next compile checks that without lowering it, and is set aside once the configuration or the checker changes. A law is proved once while its key holds: its statement and proof, those of each law it calls, and the text of every declaration they reach. `.sharp/proofs.json` keeps how each proof ended, proven or not, so an edit no law reaches proves nothing again, and an unproven law is reported again without Lean.
- **Each list of sources keeps its own record and analysis.** `sharp build` leaves the tests out, and `sharp format` and `sharp test` read them, so each list keeps what its next compile starts from, with the compiled files it lowered, in the folder of `.sharp/runs` that the `newest` file in its folder of `.sharp/sources` names, and a command after another one checks and lowers what it checks and lowers when it runs again alone. A folder no command used for a month is deleted.
- **In development, the engine compiles a file that isn't current when it loads,** so a request always runs the code on disk. The engine's `sharp.compile_command` setting names the command, in a dev `php.ini`:

```text
sharp.compile_command = "vendor/bin/sharp --no-version-check --no-extensions build"
```

- **A request runs the command at most once,** in the project root, waits for it, and loads what it wrote. The root is the nearest folder above the file that holds `.sharp/`, so a project's first compile is by hand.
- **No compile waits for another.** Each writes what it made into a folder of `.sharp/runs` of its own, named by the hash of the checker build, the configuration and each source file, and names that folder in the `newest` file of its list of sources once it wrote it, so a `sharp build` and a `sharp build` started together on one tree each pass. A request that finds a file stale while a compile runs waits for that compile, checks its file again, and runs the command only when the file is still stale.
- **The command ends with the request.** It runs in a process group of its own, and each process of the group still running once the command exits is killed, as is the whole group when the request ends first.
- **`--no-extensions` leaves the extension hosts' rules out of the compile a request waits for.** They run in `sharp build` and in CI.

### Building for production

Run `sharp build` in the release step, and ship the `.sharp` folder it writes.

```sh
sharp build
```

- **`sharp build` of the whole project compiles it before it analyzes with the hosts.** It writes the `.sharp` folder as `sharp build` writes it, laws proven, and the hosts' folder, from one analysis without the hosts and one lowering, then analyzes with the hosts and reports each issue of both once. So a save needs `sharp build` alone. A `sharp build` of named files, of staged files or of standard input, or with `--scan-only`, compiles only the hosts' folder.
- **A compile never starts another.** The command runs with `SHARP_COMPILING=1`, and so do `sharp` itself and every process it starts. A process that has it set never runs the command and never waits for a compile.
- **A command that fails adds how it ended to the refusal,** with its last lines of stderr:

```text
app/Orders/Order.sharp is out of date (app/Shared/Database/BaseModel.php changed). Run vendor/bin/sharp build. `vendor/bin/no-such-mago compile` failed with exit 127: /bin/sh: 1: vendor/bin/no-such-mago: not found
```

- **Production leaves the setting empty,** as the runtime images do. A stale deploy is then refused by the CLI, and php-http serves the build it was given.
- **A type error stops the file from running, an import its module's `imports` line leaves out included.** So does a law the checker cannot prove, a compile error that names the law and what is still to show.
- **A plain PHP class that doesn't satisfy a PHP# type it extends or implements stops `sharp build`** (section 22), and `sharp build` still writes every accepted `.sharp` file.
- **`sharp build` hides exactly what `sharp build` hides:** the same `ignore` entries and baseline hide a host rule's error from both, so the two commands report the same errors.
- **A check reads the app and never runs it.** A check is the code of an extension host, which is the folder that holds the host's file. A check names the app's classes, members and enum cases with `typeof` and `nameof` (sections 25 and 6.3), so a rename that forgets the check fails the build. In a file of a check, each other use of a class of the app, one outside the check's folder, the project's packages and the standard library, is the compile error `check-runs-the-app`, and `name()` is the one method a check calls on `typeof` of such a class. A rule the app and a check both run goes in a package. Before a command starts its hosts, `sharp build` (`--watch` too) compiles each host's folder, and each PHP# package its files name, whole, with the packages that package requires, into a folder of sharp's cache, outside the project, which only the hosts' engine reads. No other file of the app is compiled for a check, and the project's `.sharp` folder holds only what `sharp build` accepted. That compile lowers every file that lowers, whatever the checker says of it, so a check starts though the app has type errors: a host that loads a file with a type error gets the error the code raises when it runs, a host that loads a file that doesn't lower gets the checker's errors, and a host that loads a class it was not compiled gets an error that names the class and the check's line.
- **A rule that reads the whole project's structure can lag in development** until the next full compile. At deploy, `sharp build` checks every rule exactly.

## 28. Verification

Run `sharp build`: it checks types and proves each law before any code runs.

The checker verifies two kinds of facts before code runs:

- **Structure,** meaning what a namespace may import, is a module's `imports` line (section 32), which the checker checks as it checks types.
- **Values:** facts the code guarantees, written as laws.

**A class states its laws in PHP#,** with `law`. A law is a claim over every value of its parameters, `law name(parameters) => claim;`, and the checker proves it alone. A law the checker cannot prove alone carries a body after its claim, in place of the `;`, and the body is its proof, in ordinary PHP#. Laws and their proofs live in the `.sharp` file, beside the code they state facts about. The checker turns each law into a Lean theorem in `.sharp/`, and Lean's kernel checks every proof. Nobody writes or reads Lean.

<!-- example class-law -->
```csharp
// app/Shared/Money.sharp
namespace App.Shared;

public class Money
{
    public Money(public int amount { get; }, public string currency { get; }) { }
    public Money add(Money other) => new Money(this.amount + other.amount, this.currency);
    public Money times(int n) => n <= 0 ? new Money(0, this.currency) : this.add(this.times(n - 1));

    law addKeepsCurrency(Money a, Money b) => a.add(b).currency == a.currency;   // compiles: the checker proves it alone
    law timesKeepsCurrency(Money m, int n) => m.times(n).currency == m.currency   // compiles: its body proves it
    {
        if (n <= 0) {
            return;                                     // m.times(n) is new Money(0, m.currency)
        }
        Money.timesKeepsCurrency(m, n - 1);             // the law for the smaller n
        Money.addKeepsCurrency(m, m.times(n - 1));      // adding keeps that currency
    }
}
```

**A law's body is ordinary PHP#.** It holds `if` and `else`, `match` statements whose arms are blocks, locals, `return;`, and calls of laws as statements, and nothing else. It has no effects.

- **Each `if` and each `match` arm is a case** that knows its condition, or its pattern and its `when` guard. An arm that joins patterns with `or` is a case for each of them. A `match` in a body takes every arm a `match` takes, of a parameter of the law, a value a pattern of the body names, or a property of one.
- **`return;` closes the case it ends.** The checker proves the claim there with what the case knows. So does the end of the body.
- **A call of a law is a fact the case knows from then on:** the claim of that law for the call's arguments. Its arguments are any pure expressions.
- **A law is reached through its class's name,** as a static method is, as `Money.addKeepsCurrency(m, x)`. A module's law is reached as `Module.name(…)` (section 32).
- **A law is called only as a statement of a law's body.** A law never runs, so a call of it anywhere else is a compile error.
- **Every proven law is a fact later laws may call,** and the checker's own steps use the laws a body calls.

<!-- example law-calls -->
```csharp
// app/Shared/Money.sharp
namespace App.Shared;

public class Money
{
    public Money(public int amount { get; }, public string currency { get; }) { }
    public Money add(Money other) => new Money(this.amount + other.amount, this.currency);
    public static bool same(Money a, Money b) => Money.addKeepsCurrency(a, b);   // compile error: `Money.addKeepsCurrency` is a law, and only a law's body calls a law, as a statement of its own

    law addKeepsCurrency(Money a, Money b) => a.add(b).currency == a.currency;
    law addTwiceKeepsCurrency(Money a, Money b) => a.add(b).add(b).currency == a.currency
    {
        Money.addKeepsCurrency(a, b);
        Money.addKeepsCurrency(a.add(b), b);
    }
}
```

### Laws that call themselves

Call a law inside itself only on a smaller value, as the rest of a list.

**A law calls itself only on a smaller value:** a list's rest from a list pattern the body matched, or an int one step towards a bound the body tested, as a method's recursion does (below). Any other call of itself, and two laws that call each other in a cycle, is the compile error "a law calls itself only on a smaller value".

<!-- example law-recursion -->
```csharp
// app/Shared/Money.sharp
namespace App.Shared;

public class Money
{
    public Money(public int amount { get; }, public string currency { get; }) { }
    public Money add(Money other) => new Money(this.amount + other.amount, this.currency);

    public static Money sum(Money total, List<Money> items) => match (items) {
        [] => total,
        [Money first, ...List<Money> rest] => Money.sum(total.add(first), rest),
    };

    public static int total(List<Money> items) => match (items) {
        [] => 0,
        [Money first, ...List<Money> rest] => first.amount + Money.total(rest),
    };

    law addKeepsCurrency(Money a, Money b) => a.add(b).currency == a.currency;
    law sumKeepsCurrency(Money total, List<Money> items) => Money.sum(total, items).currency == total.currency
    {
        match (items) {
            [] => { return; },
            [Money first, ...List<Money> rest] => {
                Money.sumKeepsCurrency(total.add(first), rest);   // the law for the list's rest
                Money.addKeepsCurrency(total, first);
            },
        }
    }
    law totalJoins(List<Money> a, List<Money> b) => Money.total([...a, ...b]) == Money.total(a) + Money.total(b)
    {
        match (a) {
            [] => { return; },
            [Money, ...List<Money> rest] => { Money.totalJoins(rest, b); },   // the law for a's rest
        }
    }
}
```

<!-- example law-smaller-value -->
```csharp
// app/Shared/Money.sharp
namespace App.Shared;

public class Money
{
    law broken(int x) => x == x + 1 { Money.broken(x); }   // compile error: a law calls itself only on a smaller value
}
```

**`when` after a law's parameters states its condition:** the claim holds for every value that meets it. A law with `when` is called only where its condition holds, and a call where the case does not know it is an error that names the condition still to show.

<!-- example law-when -->
```csharp
// app/Shared/Refunds.sharp
namespace App.Shared;

public class Refunds
{
    public static int refundable(int paid, int refunded) => Math.max(paid - refunded, 0);

    law neverAbovePaid(int paid, int refunded) when paid >= 0 && refunded >= 0
        => Refunds.refundable(paid, refunded) <= paid;
    law refundOfNothing(int paid) when paid >= 0 => Refunds.refundable(paid, 0) == paid;
    law refundOfAnything(int p, int r) => p < 0 || Refunds.refundable(p, r) <= p
    {
        Refunds.neverAbovePaid(p, r);                     // compile error: still to show for the call Refunds.neverAbovePaid(p, r): p >= 0 && r >= 0
    }
}
```

**A law's claim and its `when` condition compute ints exactly,** since a law never runs. `Money.total(a) + Money.total(b)` in a claim never overflows, so a sum law holds for a list's rest wherever the code it calls runs. The code a law calls throws `OverflowException` where it overflows at runtime (section 24), and a law holds wherever its code throws.

**A case the checker cannot close is the error `law-unproven`** on the law. It names the case's conditions and the claim still to show, in PHP#, and a `help` line names a call of the law itself on a smaller value when the case makes none:

<!-- example law-unproven -->
```csharp
// app/Shared/Money.sharp
namespace App.Shared;

public class Money
{
    public Money(public int amount { get; }, public string currency { get; }) { }
    public Money add(Money other) => new Money(this.amount + other.amount, this.currency);
    public Money times(int n) => n <= 0 ? new Money(0, this.currency) : this.add(this.times(n - 1));

    law timesIsZero(Money m, int n) => m.times(n).amount == 0   // compile error: law timesIsZero is not proven
    {
        if (n <= 0) {
            return;
        }
    }
}
```

```text
error[law-unproven]: law timesIsZero is not proven
  when n > 0, still to show: m.add(m.times(n - 1)).amount == 0
  help: the law for a smaller n is the call Money.timesIsZero(m, n - 1)
```

**A law that names two or more cases of one enum names every case of it,** so an enum that gains a case leaves no law stated for the cases it had. A law that names one case is stated for that case alone, and the cases a law's body splits on don't count, since a parameter of the enum's type already covers every case. A law whose condition and claim name some of an enum's cases and not all of them is the error `law-missing-case` at the law's name, which names each missing case:

<!-- example law-missing-case -->
```csharp
// app/Shared/Size.sharp
namespace App.Shared;

public enum Size
{
    case Small;
    case Medium;
    case Large;

    public Size other() => match (this) {
        Size.Small => Size.Large,
        Size.Medium => Size.Medium,
        Size.Large => Size.Small,
    };

    public bool isFirst() => this == Size.Small;

    law otherSwapsEachCase() => Size.Small.other() == Size.Large && Size.Large.other() == Size.Small;   // compile error: Law otherSwapsEachCase names Size.Small and Size.Large, and not Size.Medium.
    law otherSwapsEveryCase() => Size.Small.other() == Size.Large && Size.Medium.other() == Size.Medium && Size.Large.other() == Size.Small;   // compiles: it names every case of Size
    law smallIsFirst() => Size.Small.isFirst();   // compiles: it names one case
}
```

```text
error[law-missing-case]: Law otherSwapsEachCase names Size.Small and Size.Large, and not Size.Medium.
  help: State it for Size.Medium too, or over every Size: `law otherSwapsEachCase(Size size) => …`
```

### Laws of modules, classes and interfaces

Write a law that spans classes in `Module.sharp`, and one about a single type on that type.

**A module states laws that span its classes** in `Module.sharp` (section 32), with bodies as a class's laws have.

<!-- example module-law -->
```csharp
// app/Tenant/Store/Module.sharp
namespace App.Tenant.Store;

module
{
    law receiptMatchesRefunds(int paid, int refunded) => Receipts.refundable(paid, refunded) == Refunds.remaining(paid, refunded);
    law receiptNeverNegative(int paid, int refunded) when refunded <= paid => Refunds.remaining(paid, refunded) >= 0
    {
        Module.receiptMatchesRefunds(paid, refunded);
    }
}
```

A law the checker cannot prove is a compile error that names it (section 27).

**A class or a struct that declares `==` states the laws `==` and `hash()` owe,** as laws of its own that the checker proves like any it states (section 19). A user's law calls them as it calls any law.

**An interface states laws that each PHP# class implementing it proves,** with no body of its own (section 22). Each class that implements the interface and is not abstract proves each law with the interface's values read as its own, so a call of the interface's method in the claim runs the class's method. A proof that breaks is `law-unproven` on the class, and names each of its methods the law calls: "`MemoryLedger.credit` breaks `Ledger.creditAdds`." A law over the interface's values takes the interface's laws as facts, and knows its methods only through them. A plain PHP class that implements an interface with laws is the error `interface-law-implementer`: "`App.Books.FileLedger` is plain PHP, which can't prove `Ledger.creditAdds`. Write it in PHP#."

### What a law may run

Call only pure code from a law.

<!-- example guide-pure-law -->
```csharp
public class Till
{
    public static int doubled(int cents) => cents + cents;

    law doubledIsTwice(int cents) => Till.doubled(cents) == 2 * cents;   // compiles
}
```

**Laws hold only over pure code** (section 29). The checker translates pure PHP# code to Lean, and Lean's kernel checks the proofs. A law reaches the code it calls, and that code's own calls, and code no law reaches is never translated or refused:

- **A method may call itself, or a method of its class that calls it back, only on a smaller value:** a list's rest from a list pattern, which no code assigns, or `n - 1` or `n + 1` towards a bound an `if`, `?:`, `&&`, `||` or `match` comparison tested. The bound is an int literal, tested with `<`, `<=`, `>` or `>=`, or another int parameter the call passes on unchanged, tested with `<` or `>`.
- **A `for (… of …)` loop over a List, or over a Map's entries,** reaches a law when its body only adds pure int values to int locals with `+=` or `++`, each under an `if` or not, and never reads a local it adds to.
- **A list pattern takes one rest, anywhere in it,** and each element names a value or only a type. `[...a, x, ...b]` appends the lists.
- **A law reaches the standard library from its PHP# source, as it reaches the project's code,** so a type such as `Instant` translates from its declaration and each member a law calls, and a member that calls plain PHP is refused where the law reaches it, as the project's would be. `Math.max` and `Math.min` on ints, a List's `count()`, `isEmpty()`, `isNotEmpty()`, `map`, `filter`, `join`, `any` and `all`, and a Map's literal, `count()`, `isEmpty()`, `isNotEmpty()`, `get`, `has`, `keys()`, `values()`, `filter`, `any`, index read and loop over its entries, keep the checker's own model of what they give, and so does `(string)` of an int, its decimal digits. `Instant.toString()` writes its UTC text in PHP# with no plain PHP, so a law reaches the text it gives. A law that reaches another member of a List or a Map is refused, naming those it reads.
- **`<`, `<=`, `>`, `>=` and `<=>` on two values of one class run the class's own `operator <=>`,** so a law that orders two `Instant`s proves through `Instant`'s.
- **`==` and `!=` on two values of a struct that declares no `operator ==` compare each field with that field's own `==`, and on two values of a class that declares `operator ==` run it,** so a law that compares two `Instant`s proves. On two Lists they compare as many elements on each side, and each pair by the element's own `==`, so `marks == marks` on a `List<Mark>` proves, and so does `==` on two structs with a `List<Mark>` field. With a nullable side they compare as section 19 lifts them: null equals only null, and two values run the class's `==`, so `stamp.at == at` on an `Instant?` and an `Instant` proves, and so does `==` on two structs with an `Instant?` field.
- **A value of a class holds the fields of every PHP# class above it,** so a law reads a field, calls a method and runs `new` through `: super(…)` with what a PHP# parent declares, at any depth. The first plain PHP class above it, and each class above that, is plain PHP: a law carries the value and takes it as a parameter, and a read of a member such a class declares, or a `new` that runs its constructor, is refused where the law reaches it.
- **A constructor whose body only checks its arguments and throws, as `Instant`'s `if (nanosecond < 0 || nanosecond > 999_999_999) { throw new ArgumentException(…); }` does, reaches a law, and its checks are a precondition of the value,** so `new Instant(s, n).nanosecond <= 999_999_999` proves, as a throw breaks no law. A constructor body that does anything else is refused where the law reaches it.
- **Each refusal names what to write instead,** as these do:

```text
Law summed reaches a loop in Shape.sum. Write the method as recursion that calls itself on a smaller value.
Law joinedText reaches a loop that does more than count or sum in Shape.joined. Write the method as recursion that calls itself on a smaller value.
Law cappedHolds reaches a loop that reads a local it adds to in Shape.capped. Write the method as recursion that calls itself on a smaller value.
Law reachesZero reaches a recursion that does not get smaller in Shape.up. Write the method as recursion that calls itself on a smaller value: a list's rest from a list pattern, or an int one step towards a bound a condition tested.
Law nullIsSmall reaches a pattern that names a value outside the condition of an if or a ?: in Shape.big. Write the test as the condition of an if or a ?:, and read the value it names in the branch it decides.
Law shapeIsShape reaches a type test of the interface Figure in Shape.isShape. A law tells apart only the implementers of a sealed interface. Declare `Figure` sealed.
Law readsBase reaches the plain PHP property Base.x in Shape.readsBase. Write the code the law reaches in PHP#, or pass the value plain PHP computes to the law as a parameter.
```

<!-- example law-reach -->
```csharp
// app/Shared/Steps.sharp
namespace App.Shared;

public class Steps
{
    public static int walk(int n)
    {
        if (n <= 0) {
            return 0;
        }
        return 1 + Steps.walk(n - 1);                   // n - 1 towards the bound 0 the if tested
    }

    public static int climb(int i, int top) => i >= top ? 0 : 1 + Steps.climb(i + 1, top);

    public static int size(List<int> items)
    {
        let count = 0;
        for (const item of items) {
            count++;
        }
        return count;
    }

    law twoSteps(int unused) => Steps.walk(2) == 2;
    law climbsTwo(int unused) => Steps.climb(0, 2) == 2;
    law sizeIsCount(List<int> items) => Steps.size(items) == items.count();
}
```

### Invariants of state machines

Write a `law` in a `machine` for what must hold after every move. The build proves it.

<!-- example guide-invariant -->
```csharp
public machine Deposit
{
    case Empty
    {
        public Deposit.Filled fill() => Deposit.Filled(1);
    }

    final case Filled(int cents);

    law positive(Deposit.Filled filled) => filled.cents > 0;

    public static Deposit.Empty empty() => Deposit.Empty;
}
```

**A state machine is a `machine`** (section 20.2), and its invariants are its laws: the checker proves each one after every entry point and every move that gives its case, and a failed proof prints the moves that break it:

<!-- example machine-invariant -->
```csharp
// app/Refund.sharp
public machine Refund
{
    case Open
    {
        public Refund.Paid pay(int cents) => Refund.Paid(cents);
    }
    final case Paid(int cents);

    public static Refund.Open open() => Refund.Open;

    law paidIsPositive(Refund.Paid paid) => paid.cents > 0;        // compile error: paidIsPositive breaks after open() → Open, pay(cents: 0) → Paid(cents: 0)
}
```

**A state that holds data is a sealed interface's implementer, or an enum's data case,** and a law tells the states apart. A sealed interface's implementers (section 20.1) are every value it has, so `is` and `match` on its value test which implementer it is, and the branch reads that implementer's get-only properties. A data case's pattern reads its fields, and so does a property read of a value the pattern names. An interface that is not sealed has implementers a law cannot list, so a law that reaches a type test of its value is refused.

### 28.1 Lean files

Write a law in the `.sharp` file of the code it is about. Its proof sits in that file too.

<!-- example guide-law -->
```csharp
public struct Money
{
    public Money(public int cents { get; }) when cents >= 0 {}

    law neverNegative(Money money) => money.cents >= 0;
}
```

A law and its proof sit in the `.sharp` file that states it.

```text
app/
├── Shared/
│   └── Money.sharp              <- states and proves the laws addKeepsCurrency and timesKeepsCurrency
└── Tenant/Store/
    ├── Module.sharp             <- the module (section 32), its imports line, and the law receiptMatchesRefunds
    ├── Receipts.sharp
    ├── Refunds.sharp
    └── StoreService.sharp
```

- **The checker generates the Lean translation of pure code and the theorem of each law into `.sharp/`,** never into the source tree, on each compile. No Lean file of the project proves a law.
- **A law's generated statement is named by its class's full name and the law's name,** as in `App.Shared.Money.addKeepsCurrency`. A module law's is named by its namespace, `Module` and the law's name, as in `App.Tenant.Store.Module.receiptMatchesRefunds`.
- **A law the checker cannot prove is a compile error that names it,** with what is still to show.
- **Names match exactly.** Translated code keeps its PHP# names in Lean, with no prefix.
- **The checker names the law in each error about it,** as in `law addKeepsCurrency is not proven`.

## 29. Effects

Take each effect's object in the constructor. A method that calls it has the effect, and no line states it.

An effect is anything a method does beyond computing its result: database, network, files, clock, randomness, mail. PHP# tracks effects through the objects a class holds, a model called object capabilities. It also records every call into plain PHP, whose effects its `extern` line states, and every `emit`, which raises an event and has the effect `Events` (section 15).

**A call of an `async` method has the method's effects, whether it is awaited at once or later** (section 34). `await` adds none of its own, and a method that awaits a call needs the effects the call's method has, as one that calls it plainly does.

**Any PHP# code may call plain PHP that an `extern` line declares,** such as a library's classes, facades and models. Most libraries are plain PHP, so this is how PHP# code uses them. PHP's own built-in functions are the exception: the standard library replaces them (section 8).

<!-- example plain-php-calls -->
```csharp
import Illuminate.Support.Facades.DB;

public class OrderReport
{
    public int openCount() => DB.table("orders").where("status", "open").count();
}
```

### `extern` declarations

Declare the effects of plain PHP once, with `extern` in a `.sharp` file.

**The effects of plain PHP are declared once, with `extern`.** A `.sharp` declaration file names a plain PHP class, one of its methods or a function, and its effects after `uses`. A declaration holds no code.

<!-- example extern-declaration -->
```csharp
// app/Stubs/Stripe.sharp
namespace App.Stubs;

import Stripe.StripeClient;

extern StripeClient uses Http;
```

- **A declaration file is an ordinary `.sharp` file.** Its `namespace` line matches its path, as section 5 requires.
- **`extern` covers a whole class, one method or a function,** each after importing it: `extern StripeClient uses Http;`, `extern Carbon.now uses Clock;`, `extern Pdf.render uses Files;` for a function after `import Vendor.Pdf;`, or `extern Foundation.now uses Clock;` for a function a library declares outside any namespace, after `import Illuminate.Foundation;` and the `extern namespace` line that gives its folder that namespace (section 23). `extern namespace WordPress for WP_Post;` declares no effect: it gives a library's folder of root names the namespace its functions are declared through, as `extern WordPress.get_post uses Database;` (section 23).
- **Every `extern` line ends in `uses`,** which states its effects on purpose. `uses none` declares the class, method or function pure, as in `extern BigDecimal uses none;`, a list names its effects, and `uses any` declares that it may have any effect, as `extern Container.make uses any;` does: code that reaches it is never pure, never takes part in a law (section 28), and fits no `uses`. A line without `uses` is a compile error, "State its effects: `uses none`, `uses <effects>`, or `uses any`.", so a line written only for its signature never claims its target pure. `uses none` and `uses any` stand alone, so `uses any, Http` is a compile error. An `extern namespace` line states no effects (section 23).
- **An `extern` of a method or a function may state its signature,** as `extern string Routing.route(RouteName name) uses Http;` does, and its `uses` follows the signature (section 23). A function value its `callable` parameter takes (section 7) adds its own effects to the call, as any function plain PHP is given does.

<!-- example extern-functions -->
```php
namespace Vendor\Pdf;

function render(string $html): string { return $html; }
```

<!-- example extern-functions -->
```csharp
// app/Stubs/Functions.sharp
namespace App.Stubs;

import Illuminate.Foundation;
import Vendor.Pdf;

extern namespace Illuminate.Foundation for now;
extern Pdf.render uses Files;        // compiles: Pdf.render(html) has the effect Files
extern Foundation.now uses Clock;    // compiles: Foundation.now() has the effect Clock
extern now uses Clock;               // compile error: a bare name names a class, and no class now exists
```

- **Each class, method or function has at most one `extern` declaration in the whole project.** A second one is a compile error, as declaring a class twice is.
- **Every plain PHP class, interface, trait and function PHP# code reaches has an `extern` line.** A call, a `new`, a static call or a property read of plain PHP that no line declares is a compile error that names the line to write: "`Mailchimp` has no `extern` line.", with `extern Mailchimp uses any;` as the line. PHP's built-ins the standard library declares are declared already.
- **One line for a class covers its members, and a method's own line overrides its class's line.** After `extern CarbonImmutable uses none;` and `extern CarbonImmutable.now uses Clock;`, `CarbonImmutable.now()` has the effect `Clock` and `date.addDays(1)` is pure.
- **A call has the effects of the line of the class, trait or interface that declares the method it calls,** and nothing passes from the class a call goes through or from the call that returned the object. A facade's docblock `@method` declares the method on the facade, so `DB.table(…)` takes `DB`'s line. `new` takes the line of the constructor it runs: the constructor's own member line, else its class's, and a read of a property takes the line of the class that declares it. `StripeClient.charges().create(…)` has the effects of `StripeClient`'s line for `charges()`, and of the line of the class `charges()` returns for `create(…)`, which a project declares on its own, so `Order.all().sum("total")` has only `Database` from `all()` after `extern Collection uses none;`.

### What an `extern` line covers

Write `extern Name uses Effect;` for a plain PHP class or function your code calls, naming each effect it has.

<!-- example guide-extern -->
```php
class Ledger
{
    public static function record(string $line): void {}
}
```
<!-- example guide-extern -->
```csharp
extern Ledger uses Database;

public class Books
{
    public void add(string line)
    {
        Ledger.record(line);
    }
}
```

- **A plain PHP trait's member is one body, so its `extern` line covers every class that takes the member from the trait.** After `extern Dispatchable.dispatch uses Database;`, `ReceiveEvent.dispatch(…)` has the effect `Database` where `ReceiveEvent` lists `Dispatchable` in its header. A class that writes `dispatch` itself runs its own body, which the line does not cover.
- **Building and reading data never has an effect.** A constructor, `parse`, `createInstance`, every property accessor and a `lazy` body reach no effect (sections 6.1, 6.5 and 25), and a read or a build with an effect is a method or a static factory.
- **Reflection has the effects of the code it runs** (section 25). `Property.get` and `Property.set` run an accessor no `uses` can name, so each may have every effect. Building an object has no effect, so `new (type)(…)` of a class PHP# constructors build is pure, as `new T(…)` is, whichever subclass the class value holds, and a class value that can name a class plain PHP declares, or a PHP# class plain PHP extends, takes the effects of those classes' constructor lines. `createInstance` and `Class<T>.parse` build only a class whose construction is pure, so each is pure. `Parameter.defaultValue()` reads only a default that runs no code and refuses any other, so it is pure. `Property.defaultValue()` and `Field.defaultValue()` run the initial value they read, so they have the effects of each one the program declares that is not constant. A constant initial value, as `null`, `0`, `[]` or an enum case, runs no code, so in a program whose initial values are all constant a method held to `uses Database` reads one. `Method.createDelegate` and `Method.createInvoker` are pure, and a call of the value each gives has the effects its function type lists, which the method's own must fit. `Field.get`, `Field.set` and every `isInitialized` run no code a project wrote, so each is pure. `attributes<T>()` creates attributes, so it is pure when `T` is a PHP# class that no plain PHP class extends, whose constructor and initial values have no effects (section 1), and may have every effect for a plain PHP `T` or for `Object`. `attributeData<T>()` builds no attribute, so it is pure.
- **A constructor has no effects,** so building an object never has one. A PHP# constructor body, a named constructor, the property initial values and `: super(…)` and `: this(…)` arguments a constructor runs, and a type's own declared `parse` may store an effect object they are given, but call none, call no plain PHP whose `extern` line gives the member an effect, and emit no event. The refusal is at the first call that reaches the effect: "`Order.Order` calls `Clock.now`, which has the effect `Clock`, and a constructor has no effects.", with "Take the value as a parameter, or build it in a static method." as the help. A static method keeps its effects, so `Order.place(clock)`, which calls `clock.now()` and passes the `Instant` to `new Order(…)`, has the effect `Clock`. A `: super(…)` to a plain PHP class runs that class's constructor line, so `extern Model.__construct uses none;` makes it pure, and with only `extern Model uses Database;` it is refused, with the constructor line to write as the help. `new` of a PHP# class is pure, since its constructor is refused where it has an effect. An effect class's constructor has none either, so `SystemPostgresDatabase`, `SystemMySqlDatabase` and `SystemSqliteDatabase` each connect on their first query, as Doctrine DBAL's `Connection` does.
- **A property's read and write have no effects** (section 6.1). A `get`, a `lazy` body, a `set`, an `init`, a behavior's `get` and `set`, a `willSet` and a `didSet` that reach an effect are refused at the call that leads to it, and a read or a write gives its caller none.
- **A project declares the effects of every library it uses,** conventionally in `app/Stubs`. PHP# ships declarations for no framework, so every library is declared the same way. `sharp convert` writes `extern X uses any;` there for each plain PHP class a converted file reaches that has no line, so the converted file compiles, and the project narrows each `uses any` to the effects it knows.

### `extern` attributes and PHP's declarations

Write an attribute on an `extern` line as on any declaration.

- **An `extern` line takes any attribute, which the class, method or function it declares carries as its own,** as every declaration takes one (section 1). The checker reads it as the declaration's, so a `[DynamicallyAccessed]` written on a class's line marks a library's attribute class or base class whose source carries no mark, as `[DynamicallyAccessed] extern Model uses Database;` marks Eloquent's `Model` (section 5). At run time PHP#'s `typeof(X).attributes<T>()` and `Method.attributes<T>()`, and plain PHP's `ReflectionClass`, `ReflectionMethod` and `ReflectionFunction` `getAttributes()`, give the declaration's own attributes and then the line's, though no code loads the file that holds the line. A method takes them on the line of the class that declares it, so an attributed line of a method the class only inherits is a compile error that names that class. An `extern namespace` line (section 23) declares nothing, so an attribute on it is a compile error. `import` and `extern` stay separate lines.

<!-- example extern-attributes -->
```csharp
// app/Stubs/Symfony.sharp
namespace App.Stubs;

import Symfony.Component.EventDispatcher.Attribute.AsEventListener;

[DynamicallyAccessed]
extern AsEventListener uses none;   // compiles: AsEventListener carries [DynamicallyAccessed], so a method marked
                                    // [AsEventListener] is never too wide
```

<!-- example extern-attributes -->
```csharp
// app/Stubs/Model.sharp
namespace App.Stubs;

import Illuminate.Database.Eloquent.Model;

[DynamicallyAccessed]
extern Model uses Database;   // compiles: Model is no attribute class, so the mark covers each class that extends
                              // it, whose public and protected methods are never too wide
```
- **PHP's own built-in functions and exception classes come declared.** PHP#'s Composer package declares the effect of each built-in function the standard library calls, so `Files` has the effect `Files`. Each built-in exception class is declared `uses none`, so pure code may `throw new ArgumentException("empty")`.
- **A question a project's check asks the compiler has no effect,** since the same check gets the same answer for the same program. So a check, which is pure, asks any method of `Sharp.Analysis` that reads the analyzed program, such as `FileAnalysis.sourceFile()`, and still can't read the disk, the clock or the network.

### Built-in effects

Take the standard library's effect class, as `Clock`, in the constructor where PHP code would call a built-in with an effect.

<!-- example guide-builtin-effect -->
```csharp
import Sharp.Time.Clock;

public class Stamper
{
    public Stamper(private Clock clock) {}

    public string today() => this.clock.now().toString();
}
```

### The fourteen effect classes

Name an effect class in `uses` by its class name alone, as `uses Database`, with no import.

<!-- example guide-effect-classes -->
```csharp
public interface Reports
{
    async string daily() uses Database;
    void print(string report) uses Console;
}
```

**The standard library's fourteen effect classes replace PHP's built-ins for their effects.** Each lives in the namespace of its domain (section 23), and a `uses` names it by its class name with no import. A name in `uses` resolves as any class name does, so a class the file imports or declares under the name, or one in the file's own namespace, wins over the effect, as `App.Math` wins over `Math`, and a file that imports a facade named `Http` imports the effect under another name, `import Sharp.Net.Http as HttpEffect;`:

- `Database`, in `Sharp.Data`, replaces PDO.
- `Http`, in `Sharp.Net`, replaces curl.
- `Files`, in `Sharp.IO`, replaces every file function outside standard output and standard error.
- `Console`, in `Sharp.IO`, replaces printing to standard output and standard error. Its `isInputRedirected()`, `isOutputRedirected()` and `isErrorRedirected()` tell whether each stream is a file or a pipe rather than a terminal, as .NET's `Console.IsOutputRedirected` does, so a program writes color only to a terminal.
- `Process`, in `Sharp.System`, replaces `exit` and `shell_exec()`. Its `exit` takes an `ExitCode`, the status `main` returns (section 27). Its `waitForSignal(signal)` completes on the next delivery of a `PosixSignal`, `SIGINT`, `SIGTERM`, `SIGHUP` or `SIGQUIT`, as Rust's `tokio::signal` does: once a program has waited for a signal, that signal no longer ends the process, so the task that waited cleans up and calls `exit`.
- `Clock`, in `Sharp.Time`, replaces `time()`, and its `now()` gives an `Instant`.
- `Random`, in `Sharp`, replaces `random_int`.
- `Cache`, in `Sharp.Data`, replaces the APCu functions.
  - `Cache.set` and `Cache.getOrCreate` take `tags` after `expiresAfter`, as ASP.NET Core's `HybridCache` does, and `Cache.removeByTag(tag)` removes every entry set with the tag, and no error when the tag has none. An entry set again takes the tags of its last `set`.
  - `Cache.increment(key, by = 1, expiresAfter = null)` adds `by` to the number the key holds in one step no other process interleaves with, and gives the new value, as Redis' `INCRBY` does: `SystemCache` runs one SQLite statement, an upsert with `RETURNING`, so processes that share a cache file count one key exactly. A missing or expired key starts from 0 and takes `expiresAfter`, and a later increment keeps the expiry already set, as `EXPIRE … NX` does, so the first hit of a window sets the window's end, which makes a fixed-window rate limit. A key whose value is no number throws `UnexpectedValueException`. `FakeCache.increment` adds the same way, and no entry of a `FakeCache` expires.
  - `RedisCache`, in `Sharp.Data`, keeps the cache in Redis, which every machine that reaches the server shares, as ASP.NET Core's Redis distributed cache does. A module binds `singleton Cache = new RedisCache(new RedisConnection(url))`, `url` a `redis://` or `rediss://` URL with its password and database number. When Redis closes the connection, as a restart of it does, the next command opens a new one, waiting within `syncTimeout` for a Redis that is down or still loading its data. A command Redis may already have read throws `IOException` and is never sent again. A tag is a Redis set of its keys, `increment` runs `INCRBY` and `PEXPIRE … NX` in one `MULTI`, and `set`, `remove` and `removeByTag` each run as one script.
- `Locks`, in `Sharp.Data`, keeps named locks. An app binds its store, as it binds `Cache`: `singleton Locks = SystemLocks;` keeps them in the app's database as Laravel's database lock store does: the table `sharp_locks`, which `SystemLocks.install(schema)` records in the `MigrationBuilder` of one of the app's migrations under `app/Migrations/`, as `Jobs.install(schema)` records its tables, holds one row for each held name, so every worker and machine that reaches the database shares the lock. `Locks.run` on a database without the table throws `Locks: the table sharp_locks does not exist. Call SystemLocks.install(schema) from a migration in app/Migrations/.` `Locks.run(name, holdFor, body, wait)` takes the lock, runs `body`, and releases the lock whether `body` returns or throws, giving what `body` gives. A lock held elsewhere is tried again every 100 milliseconds until `wait`, `Duration.zero` by default, passes, and then `run` throws `LockTakenError` naming the lock. A lock whose holder died is taken again after `holdFor`, and each row keeps a random owner, so only the run that took the lock releases it. There is no `acquire` or `release`. PostgreSQL, MySQL and SQLite are supported. `RedisLocks` keeps them in Redis instead: a lock is the key `sharp:lock:<name>`, taken with `SET … NX PX` for `holdFor`, and released by a script that deletes the key only while it holds the run's owner.
- `Mail`, in `Sharp.Net`, replaces `mail()`.
- `Dns`, in `Sharp.Net`, replaces `dns_get_record()` and `gethostbyname()`.
- `Environment`, in `Sharp.System`, replaces `getenv()` and PHP's other environment functions.
- `PhpGlobals`, in `Sharp.Interop`, replaces `global`, `$GLOBALS` and the superglobals, and runs a plain PHP file in the global scope.
- `RateLimits`, in `Sharp.Net`, counts a route's requests across every worker of the server.
- `Logger`, in `Sharp.Logging`, writes a record with a level, a message and fields. Its `error` and `critical` also take the exception.
- `HttpResponseFeature`, in `Sharp.Net`, sends a response's status, headers and body: the server's, or a test's.

A bare call of a replaced function names no function (section 8), and a PHP built-in class names no class (section 23), so only the standard library reaches them. Inside it, creating a built-in class has the effects its `extern` lists, as creating a `DateTimeImmutable` reads the clock.

### Transactions

Write every change that must happen together inside `Database.transaction`.

**`Database.transaction(body)` is the one way to write in a transaction.** It begins a serializable transaction, commits when `body` returns and rolls back when it throws, and gives what `body` returns. Its parameter is a `Function<T() uses Database, Events, Clock>`, so the body reaches the database, emits, reads the time and enqueues a job, which commits or rolls back with the body's rows, and a body that sends mail or calls an API is a compile error, since a rollback can't take either back. When the database refuses the transaction because another one changed what it read, the whole body runs again, up to `Database.ATTEMPTS` times, five, and then `transaction` throws a `IOException` whose previous exception is the last refusal. So two requests that read a stock count and write it back one lower both take effect, where at Read Committed one sale is lost. Each `await emit` in the body returns at once, and its event waits until the transaction commits, and then reaches the app's `Dispatcher`, whichever class the app binds, in emit order, and `transaction` awaits its listeners before it returns. A rollback, or a run of the body again, drops it, so no listener acts on a change that didn't land. A call a body made runs in its transaction, one it starts with `Async.parallel` or `Clock.timeout` included, and a `transaction` among them runs in the open one. Each `Database` has one connection, and a transaction holds it until it commits or rolls back. A statement or a `transaction` from any other call waits for that, first come first served. The transaction gives up the connection before the listeners of its events run, so a listener may open a transaction of its own. A wait that can never end throws `DeadlockError`, as a `synchronized` class does. The statements of an app's own `Database` subclass don't wait for a transaction. Only an `emit` a body made waits for its transaction, and an `emit` of any other call reaches the app's `Dispatcher` at once.

<!-- example database-transaction -->
```csharp
// app/Shop/Reserved.sharp
namespace App.Shop;

public event Reserved(string sku);
```

<!-- example database-transaction -->
```csharp
// app/Shop/Stock.sharp
namespace App.Shop;

import Sharp.Data.Database;
import Sharp.Net.Mail;
import Sharp.Net.MailMessage;

public class Stock
{
    public Stock(private Database database, private Mail mail) { }

    public async int reserve(string sku) => await this.database.transaction(() => this.take(sku));

    private async int take(string sku)
    {
        const left = (await this.database.scalar("SELECT count FROM stock WHERE sku = ?", [sku])) as int ?? 0;
        await this.database.execute("UPDATE stock SET count = ? WHERE sku = ?", [left - 1, sku]);
        await emit new Reserved(sku);                               // its listeners run once the transaction commits

        return left - 1;
    }

    public async void announce(string sku, MailMessage message)
        => await this.database.transaction(() => this.mail.send(message));   // compile error: the body allows only Database, Events and Clock
}
```

#### Values read before a transaction

**A transaction's body makes no new value from an old one in an object from before the body,** since `transaction` can run the body again, and the change would count twice. `+=`, `++`, a value made from the field's own old value, `add`, `insert` or a `remove` of a list's element, and the same change in a method the body calls are each `async-shared-state`, on a field, on a static and on a local from outside the body. Return the value from the body, and add it after `transaction` returns. A value the body just read is the same on each run, so setting a field to it compiles, and so does any change to an object the body created or got from a call, such as a row it read from the database. An element that a member of a `List`, `Map` or `Set` gives back, as `this.items.last()` does, was in the collection before the body, so a count on it is refused.

<!-- example database-transaction -->
```csharp
// app/Shop/Till.sharp
namespace App.Shop;

import Sharp.Data.Database;

public synchronized class Till
{
    private int sold = 0;

    public Till(private Database database, private Stock stock) { }

    public async void sell(string sku)
    {
        await this.database.transaction(async () => {
            const left = await this.stock.reserve(sku);
            this.sold += 1;                     // compile error: `transaction` can run the body again, so this counts twice
            return left;
        });
    }

    public async void sellOnce(string sku)
    {
        const left = await this.database.transaction(() => this.stock.reserve(sku));
        this.sold += 1;                         // compiles: the transaction has committed
    }
}
```

**A database borrows its connection from the process for one scope.** `SystemPostgresDatabase`, `SystemMySqlDatabase` and `SystemSqliteDatabase` are `Disposable` (section 2), and `Database` isn't, so the container gives a `scoped` database's connection back when its scope ends (section 32), and a `singleton` keeps the one it has. A `new` of one of the three has an owner as any `Disposable` does: bind the database by itself and take it in a constructor, or hold it in a `using` local. A database takes a connection with its first statement. A PostgreSQL or a MySQL connection that comes back is reset, so no setting, listener, lock or temporary table of one scope reaches the next, and one that comes back inside a transaction, or broken, is closed. A process has at most 100 connections open for one address, user and password. A scope that needs another waits up to 15 seconds for one, and then gets an `IOException` that names the limit. A connection that nobody used for 300 seconds is closed. A SQLite database's file closes when it is disposed. A child that `pcntl_fork` makes opens its own connections. Redis connections are shared instead: a process keeps one for each URL and its timeouts, which every `RedisConnection` with those uses.

**`Database.page(sql, parameters, index, size)` gives one page of a query's rows.** It returns a `Sharp.Data.Page<Map<string, Any?>>` that holds the page's `items`, its `index`, its `size`, the query's `total` row count, and `totalPages()`, `hasPreviousPage()` and `hasNextPage()`. `index` counts from 1, and an `index` or a `size` below 1 throws `ArgumentException` that names the argument and its value. The query orders its rows and has no `LIMIT` of its own: `page` appends `LIMIT size OFFSET (index - 1) * size` to it, with the two integers written into the SQL since MySQL refuses them bound, and counts the rows with `SELECT count(*) FROM (<the query>) AS page`. The query's own parameters stay bound for both statements. A count that is no `int` throws `UnexpectedValueException`. A list page's links to its other pages come from the route's own struct through `RoutePath` (section 27), as `Paths.orders.path(new OrdersRoute(page.index + 1))` does.

### Database queries

Name each class's table with `[Table]`, and read its rows with `database.from<T>()`, whose lambdas run as SQL.

<!-- example guide-query -->
```csharp
import Sharp.Data.Database;
import Sharp.Data.Key;
import Sharp.Data.Table;

[Table("members")]
public class Member
{
    [Key]
    public late int id { get; private set; }
    public late string email { get; set; }
}

public class Members
{
    public Members(private Database database) {}

    public async List<Member> at(string domain) =>
        await this.database.from<Member>().filter(member => member.email.endsWith(domain)).toList();
}
```

**A lambda passed to a parameter typed `Expression<F>` compiles to SQL.** The compiler checks the lambda as an `F` and writes its SQL for SQLite, MySQL and PostgreSQL as text, a `?` for each value it captures, and the captured values, computed at the call. Nothing of the lambda's tree exists at run time. A lambda passed to any other parameter is a closure. `database.from<T>()` gives a `TableQuery<T>`, which takes such lambdas in `filter(Expression<Function<bool(T)>>)`, `sortedBy` and `sortedByDescending(Expression<Function<V(T)>>)`, and each of these, `take(int)`, `skip(int)`, `include`, `ignoreQueryFilters` and `fromSql` gives a new `TableQuery<T>`, so the query it started from stays as it was. `toList()`, `first()`, `firstOrNull()`, `any()`, `count()` and `page(index, size)` are the calls that read: each awaits one `Database` call, `first()` throws as a `List`'s `first` does where the query has no row, and `firstOrNull()` gives `null`. A lambda holds only what the database runs: the columns of its parameter, comparisons, `&&`, `||`, `!`, `== null` and `!= null`, `list.contains(column)` of a captured list, `isEmpty`, `isNotEmpty`, `startsWith`, `endsWith` and `contains` of a string column, the last three with or without `ignoreCase: true`, `any`, `all` and `isEmpty` of a relation, a column of a related row, `any` and `all` of a captured list, `property.get(entity)` of a `Property` the query captures, `regex.matches(column)`, a field or a list inside a `[ToJson]` column, `isEmpty` and `isNotEmpty` of a text field there, `is` of a family's case, and values computed outside it. A lambda that reads a related row's column may bound its entity by a type parameter and read it through `Property` values alone, so one generic method searches the rows of any class. `regex.matches` follows the database's own regular expressions. A lambda that calls anything else, is a block, or is a stored `Function` is a compile error that names what to write instead, and so is a `sortedBy` that names a relation. A column that may be null compares as SQL does not: `note != value` also matches a row whose `note` is null, and a captured `null` makes `note == value` mean `note IS NULL`. A query that compares or orders a `Decimal` column on SQLite throws, since SQLite stores it as text.

#### How a class maps to a table

Declare each stored value as a property, and add an attribute where the database holds it another way.

<!-- example guide-mapping -->
```csharp
import Sharp.Data.ComputedColumnSql;
import Sharp.Data.NotMapped;
import Sharp.Data.Table;

[Table("transfers")]
public class Transfer
{
    public late int id { get; private set; }
    public late int amount { get; set; }
    public late int fee { get; set; }

    [ComputedColumnSql("amount - fee")]
    public int net { get; private set; } = 0;

    [NotMapped]
    public string note { get; set; } = "";
}
```

**The classes of a family can share one table.** The abstract class that names the table with `[Table]` is marked `[Tag]`, and each class below it names its rows with `[Key]`, as in any family (section 10). A query of the family gives each row as its own class, `from` of one class reads that class's rows, and `row is Subclass` in a lambda keeps them. A row whose tag names no class throws `FormatException`: "The table integrations holds a row whose type is slack, which no class of Integration has." A column only some classes have holds null in the other rows. A query filter on the class that names the table holds for each class. A family class that no table can hold is a compile error: "`Mailgun` is a class of the table `integrations` and has no key. Name it: [Key("mailgun")].", "`Mailgun` names a table of its own, and `Integration` already names `integrations`. Remove one.", "`Stripe` and `Mailgun` both have the key `stripe`. Each class of a table has its own.", and "`Stripe.limit` is an `int` and `Mailgun.limit` a `string`, in one column. Name another: [Column("…")]."

**A property of a struct with a backing type is one column, named as the property,** which holds the struct's `value`, so `Id<Domain> domainId` is the column `domainId`. It works as a key the database fills in, as a relation's key, in a query lambda and in `update`.

**A `Hashed<T>` property is one column, named as the property,** which holds the PHC string, so a column of bcrypt or Argon2id hashes another system wrote is read and verified as it is, and `migrations add` writes it as a `string` column. Any other struct is a column for each property it stores, and is read back through its constructor, which takes each by its name. A struct whose constructor requires a parameter that no property of that name stores can't be read back, so the build refuses the entity: "`Order.total` is a `Cents`, whose columns can't build it again: its constructor takes `amount`, and no property of that name stores it. Declare the property, or store it as JSON: [ToJson]."

**`Sharp.Data` maps an entity's properties, whatever their access, and no field.** An `internal` entity, a `private` key and an `internal` class a column holds are stored and read as public ones are. An attribute of `Sharp.Data` that describes a column or a relation, `[Key]`, `[Column]`, `[ToJson]`, `[ForeignKey]`, `[InverseProperty]`, `[UsingEntity]`, `[MaxLength]`, `[NotMapped]`, `[ComputedColumnSql]` or `[OnDelete]`, on a field is a compile error: "`[Key]` goes on a property, and `Visit.id` is a field, which `Sharp.Data` doesn't map. Declare it with `{ get; set; }`." A column of a `[Table]` class is never reported as unused, since the database reads and fills it.

**A `[ToJson]` property is stored in one JSON column.** A list, a map or a set that isn't a relation to entities needs `[ToJson]`, and without it the build refuses the entity: "`Order.labels` is a `List<string>`, which no column holds. Store it as JSON: [ToJson]."

**The database computes a property marked `[ComputedColumnSql("amount - fee")]` from that SQL.** No write writes it, whatever the app gave it, and `returning` and `returningOne` read it back from the database. `sharp migrations add` writes its column as a stored one with that SQL, and a column whose SQL changed is dropped and added.

**A property marked `[NotMapped]` is in no table.** It is in no statement and no migration. A row a query reads holds in it what the class's initial value and constructor give it, so it declares an initial value or is `late`. A lambda that reads it is a compile error: "`Funnel.totals` is in no table, because it is [NotMapped], so a query can't read it."

**A property of a family's type is stored in the columns of its tag and fields.** A sealed interface marked `[Tag("status")]` whose cases are structs marked `[Key("active")]` has a column named after the property, which holds the case's key, and one column for each field of each case, named `<property>_<field>`, or as `[Column]` on the field says, which also names the column of a struct property's field. `insert`, `upsert` and `updateRow` write the columns of the row's own case. A column of another case keeps the default the table gives it, or null, and gets it back when the row changes its case. SQLite can't set a default in an update, so there it becomes null.

#### Lists of entities

Name the relation of every `List` of entities on the property.

**Every `List` of entities names its relation,** with `[InverseProperty]`, `[UsingEntity]` or `[ToJson]`, one of them. `[InverseProperty(nameof(OrderLine.order))]` lists the rows whose reference, with its `[ForeignKey]`, points at this one. `[UsingEntity(typeof(PostLabel))]` lists rows many to many: `PostLabel` is an entity with its own table and key, with one such reference to each side and a constructor that requires no argument, so its `[Table]`, `[ForeignKey]`, `[Column]`, `[OnDelete]` and `[Index]` describe the table between. `include` reads through it, `insert` and `delete` of `PostLabel` add and remove a row of the list, and `migrations add` writes its table. A list that names a relation is what `include` loaded: it is declared `late` with `{ get; }` and no initial value, so `shelf.volumes.add(volume)` is a compile error, and a row is written through the database. A reference with a `[ForeignKey]` is nullable exactly when its key property is. The build refuses a `List` of entities with no attribute or two, an `[InverseProperty]` that names no such reference, and a `[UsingEntity]` whose class has no `[Table]`, not one reference to each side or a constructor that requires an argument: "`Post.labels` is a `List<Label>` that names no relation. Declare `[InverseProperty]` where each `Label` points at one `Post`, `[UsingEntity(typeof(…))]` for many to many, or `[ToJson]` to store it in a column."

#### Writes

Write each change with `insert`, `update`, `delete` or `upsert`. Nothing of a row is tracked, and changing an object writes nothing.

<!-- example guide-filters -->
```csharp
import Sharp.Data.Database;
import Sharp.Data.DbModel;
import Sharp.Data.Key;
import Sharp.Data.ModelBuilder;
import Sharp.Data.Table;

[Table("products")]
public class Product
{
    [Key]
    public late int id { get; private set; }
    public late int tenantId { get; set; }
    public late int stock { get; set; }
}

public enum ShopFilter
{
    case Tenant;
}

public class CurrentTenant
{
    public int id { get; set; } = 1;
}

public class ShopModel : DbModel
{
    public ShopModel(private CurrentTenant tenant) {}

    public void onModelCreating(ModelBuilder model) =>
        model.entity<Product>().hasQueryFilter(ShopFilter.Tenant, product => product.tenantId == this.tenant.id);
}

public class Stock
{
    public Stock(private Database database) {}

    public async int sellOne() => await this.database.update<Product>()
        .set(product => product.stock, product => product.stock - 1)
        .filter(product => product.stock > 0)
        .execute();

    public async Product add(Product product) => await this.database.insert(product).returningOne();

    public async void restock(Product product)
    {
        product.stock = 10;
        await this.database.updateRow(product).execute();
    }
}
```

**`insert`, `update` and `delete` each write when `execute`, `returning` or `returningOne` is awaited.** `insert(row)` adds one row, and `insertAll(rows)` several in one transaction. A key the database numbers that a row leaves unset is not sent, and a relation's key is read from the related object the row holds. `execute` gives how many rows were written, `returning` gives them as the database holds them, and `returningOne` gives the one row an `insert` of one row added. Neither changes the object passed in. `update<T>()` sets a column with each `set`, to a value computed from the row or before the query, a field inside a `[ToJson]` column included, on the rows `filter` keeps. `delete<T>()` removes the rows `filter` keeps. `updateRow(row)` writes every column of one row, found by its key, and `deleteRow(row)` removes it. `update` and `delete` take `fromSql`, before their other calls. On MySQL, `returning` reads the rows with a second statement in the same transaction. A write that breaks a unique index or a foreign key throws `SaveChangesError`, and any other refusal throws the driver's error.

**`hasQueryFilter` puts a condition on every read of a class.** A `DbModel`'s `onModelCreating` declares it: `model.entity<Order>().hasQueryFilter(ShopFilter.Tenant, order => order.tenantId == this.tenant.id)`, whose name is a case of an enum, and any other type is a compile error. A driver takes the model as `model:`, and one model serves every driver. Every read, count and relation of `from<Order>()`, `fromSql` included, and every `update`, `delete` and `upsert` of `Order`, carries the filter, which reads the values it captures again for each query. `ignoreQueryFilters([ShopFilter.Tenant])` leaves it out. SQL given to `Database` carries no filter. `onModelCreating` runs once for each `Database`, and again for each query when a filter reads a local.

### Upserts and raw SQL

Write `upsert` to add rows or change the ones that are there, and `fromSql` to start a query from your own SQL.

<!-- example guide-raw-sql -->
```csharp
import Sharp.Data.Database;
import Sharp.Data.Key;
import Sharp.Data.Table;

[Table("visits")]
public class Visit
{
    [Key]
    public late int id { get; private set; }
    public late int count { get; set; }
}

public class Visits
{
    public Visits(private Database database) {}

    public async int busy(int least) =>
        await this.database.from<Visit>().fromSql("select * from visits where count > ?", [least]).count();
}
```

**`upsert` adds rows, or changes the ones that are there, in one statement.** It takes a list of entities, and `execute` gives how many rows it added or changed. `database.upsert([visits], key => key.match(old => old.page, added => added.page).match(old => old.day, added => added.day)).whenMatched(change => change.set(row => row.visits, (old, added) => old.visits + added.visits)).execute()` adds a row whose key is new, and writes into the row whose key is there. The two lambdas of `set`'s value read the row that is there and the added one. `whenMatched(change => change.doNothing())` leaves the row that is there, and with no `whenMatched` every column outside the key takes the new value. With no `buildMatch` the key is the primary key. The `match` calls stand in the lambda itself, both lambdas of one `match` name the same property, and together they name the primary key or an `[Index]` with `isUnique: true`. Another set of properties is a compile error: ``` `DailyVisits` has no unique index on `page` and `day`, so the database can't tell which row is there. Add `[Index("page", isUnique: true, additionalProperties: ["day"])]`. ``` A wrong column or a value of the wrong type is the error `update` gives. PostgreSQL and SQLite run `INSERT … ON CONFLICT (key) DO UPDATE SET …` or `DO NOTHING`, and MySQL `INSERT … ON DUPLICATE KEY UPDATE`. A row that a query filter of the class hides is never changed, and a row that breaks another unique index or a foreign key throws `SaveChangesError`. With `set`, or with no `whenMatched`, it counts every row given that no query filter hides, one that keeps its values included. With `doNothing` it counts the rows it added. Many rows go in as few statements as the database's limit on values allows, in one transaction. A key the database fills in that a row leaves unset is not sent. An empty list runs no SQL and gives 0. It throws `InvalidOperationException` for `set` and `doNothing` in one `whenMatched`.

**`fromSql(sql, parameters)` starts a query from the app's own SQL,** which becomes the table the query's other calls read, so they filter, order and count its rows, query filters included. It comes before every other call of the query, and throws `InvalidOperationException` after one.

#### Isolation and interceptors

Write `isolation:` on a transaction for a weaker level, and pass an interceptor to the constructor to run code around the database's work.

<!-- example guide-isolation -->
```csharp
import Sharp.Data.Database;
import Sharp.Data.DbConnectionInterceptor;
import Sharp.Data.IsolationLevel;

public class ShopSchema : DbConnectionInterceptor
{
    public async void connectionOpened(Database database) =>
        await database.execute("SET search_path TO shop");
}

public class Sales
{
    public Sales(private Database database) {}

    public async int count() => await this.database.transaction(
        () => this.database.scalar("SELECT count(*) FROM sales"),
        isolation: IsolationLevel.ReadCommitted,
    ) as int ?? 0;
}
```

**A transaction is serializable, or `ReadCommitted` when asked,** as `database.transaction(body, isolation: IsolationLevel.ReadCommitted)`, where each statement sees what is committed when it starts. A `transaction` inside another runs in the open one, at a savepoint: when it throws, what it wrote is rolled back and its events are dropped, and the open transaction goes on, on PostgreSQL too. What it wrote and emitted otherwise waits for the outermost commit, only the outermost transaction runs again after a conflict, and two started side by side run one after another. One that names another isolation than the open one throws `InvalidOperationException`. SQLite runs each level as serializable.

**`database.readTransaction(body)` reads one moment.** Each statement inside sees what was committed when it began, as `REPEATABLE READ, READ ONLY` of PostgreSQL and MySQL. Its body runs once and may have any effect, and `execute`, every write and `transaction` inside it throw `InvalidOperationException`. Inside a serializable transaction it runs in that one, inside a `ReadCommitted` one it throws, and inside another `readTransaction` it goes on in the same moment.

**A PostgreSQL or MySQL database runs the `DbConnectionInterceptor`s its constructor takes,** as `new SystemPostgresDatabase(connection, user, password, [rows])`. `connectionOpened` runs once in each scope, before the scope's first statement and outside its transactions, on the connection the database took, so what it sets there holds for that scope alone: the pool resets a connection that comes back. A statement that starts while it runs waits for it, and a throw from it fails that statement.

**A database runs the interceptors its constructor takes,** as `new SystemPostgresDatabase(connection, user, password, statementInterceptors: [audit], transactionInterceptors: [check])`. `DbStatementInterceptor.before` and `after` run around each statement of `insert`, `update`, `delete` and `upsert`, in its transaction, with a `DbStatement`: its `kind`, `table`, `sql`, `parameters` and `changes`, each row's `before` and `after`, which `changesOf<T>()` gives typed. An upsert names no row. A row that `insert` or `updateRow` writes may still be changed in `before`. `DbTransactionInterceptor.committing(database, changes)` runs once, before the commit of a transaction that changed rows, and may write through `database`. `changes.entries<T>()` gives each row the transaction changed once, with its values before the transaction and at its end, and a row added and deleted in one transaction is no change. A throw from either rolls the transaction back. With an interceptor, `update` and `delete` read the rows they change before they write them, and lock them on PostgreSQL and MySQL.

#### Included relations

Write `include` to load a relation with its entity.

<!-- example guide-relations -->
```csharp
import Sharp.Data.Database;
import Sharp.Data.ForeignKey;
import Sharp.Data.InverseProperty;
import Sharp.Data.Key;
import Sharp.Data.Table;

[Table("authors")]
public class Author
{
    [Key]
    public late int id { get; private set; }
    public late string name { get; set; }

    [InverseProperty(nameof(Book.author))]
    public late List<Book> books { get; }
}

[Table("books")]
public class Book
{
    [Key]
    public late int id { get; private set; }
    public late int authorId { get; set; }

    [ForeignKey(nameof(Book.authorId))]
    public late Author author { get; set; }
}

public class Authors
{
    public Authors(private Database database) {}

    public async List<Author> withBooks() => await this.database.from<Author>().include(author => author.books).toList();

    public async void rename(int id, string name) =>
        await this.database.update<Author>().set(author => author.name, name).filter(author => author.id == id).execute();
}
```

**`include` loads a relation in the same statement,** as Entity Framework Core's `Include` does in its single-query form. `include(user => user.posts)` takes a lambda that reads one relation of the entity, a list or an entity, and it is a compile error to pass a column: ``include` takes a relation: `user.email` is a column. Pass `user => user.posts`.` The query's filter, order, `take` and `skip` run in a subquery of the parent's rows, each included relation is `LEFT JOIN`ed to it, and the outer `ORDER BY` repeats the parent's order and then adds its key, so the rows of one parent arrive together and fold into one entity whose list holds each row. `take`, `skip`, `first`, `firstOrNull` and `page` count parents, `count` ignores `include`, and one query reads one statement. A query includes one list, since each list multiplies the rows: a second one is a compile error, ``This query already includes `user.posts`. Each list multiplies the rows: load `user.comments` with its own query.` Reading a relation the query did not load is section 6's `late` error, which names the property, and a list never reads as empty when it was not loaded. Each query makes new objects.

### Writing migrations

After you change an entity, run `sharp migrations add <Name>`. It writes the migration.

<!-- example guide-migration -->
```csharp
// app/Migrations/M20261222000557_AddEmail.sharp
namespace App.Migrations;

import Sharp.Data.Migration;
import Sharp.Data.MigrationBuilder;

public class M20261222000557_AddEmail : Migration
{
    public override string id => "20261222000557_AddEmail";

    public override void up(MigrationBuilder schema) => schema.addColumn<string?>("users", "email");

    public override void down(MigrationBuilder schema) => schema.dropColumn("users", "email");
}
```

```sh
sharp migrations add AddEmail
```

**`sharp migrations add <Name>` writes a migration from the model's changes,** as `dotnet ef migrations add` does. It reads the app's `[Table]` classes, compares them with the model `app/Migrations/ModelSnapshot.sharp` records, and writes `app/Migrations/M<yyyyMMddHHmmss>_<Name>.sharp`, a `Migration` whose `up` makes the difference and whose `down` undoes it, with `createTable`, `addColumn`, `alterColumn`, `dropColumn`, `createIndex`, `dropIndex`, `addForeignKey`, `dropForeignKey` and `dropTable`. It then rewrites the snapshot to the model it now holds, so the next run compares with it. With no snapshot, the model is compared with nothing and the migration creates every table. A project with no `[Table]` class gets an empty migration. A model that matches the snapshot prints "No changes: the model matches app/Migrations/ModelSnapshot.sharp." and writes nothing. A property that is renamed is a drop and an add, because the command can't tell it from a new column: a comment above the `dropColumn` names `renameColumn`, which keeps the data, to write instead.

A `withPosts` method that reads `await this.database.from<User>().filter(user => user.email.endsWith(domain)).sortedByDescending(user => user.createdAt).include(user => user.posts).take(20).toList()` runs one statement: the users' filter, order and `LIMIT 20` run in a subquery, `posts` is joined to it on `posts.author_id = users.id`, and the rows fold into 20 users in order.

### Network addresses and DNS

Call `Dns.addresses(host)` to get a host's addresses.

**`Dns.addresses(host)` gives every IPv4 and IPv6 address of a host,** each once, as an `IpAddress`, in the order the system resolver gives them. The system resolver reads the hosts file before it asks a DNS server, so `localhost` resolves with no network. A name that is no host name throws `ArgumentException` before any lookup, and a host the resolver can't find throws `IOException`:

<!-- example dns -->
```csharp
// app/WebhookTarget.sharp
namespace App;

import Sharp.Net.Dns;

public class WebhookTarget
{
    public WebhookTarget(private Dns dns) { }

    public async bool isPublic(string host) => (await this.dns.addresses(host)).all(address => !address.isLoopback() && !address.isPrivate());   // compiles: WebhookTarget holds a Dns, so it has the effect Dns
}
```

<!-- example dns -->
```csharp
// app/Module.sharp
namespace App;

module
{
    transient WebhookTarget = WebhookTarget;   // the standard library's module gives it the app's Dns
}
```
<!-- run dns
public ExampleRun(private WebhookTarget target) { }
await this.target.isPublic("localhost");          // false
await this.target.isPublic("nothing.invalid");    // throws IOException
await this.target.isPublic("not a host");         // throws ArgumentException
-->

**`IpAddress`, in `Sharp.Net`, is an IPv4 or IPv6 address.** `IpAddress.parse(text)` reads either family into a `Result`, and `family` gives `IpFamily.V4` or `IpFamily.V6`. `isLoopback()` is true for `127.0.0.0/8` and `::1`, and `isPrivate()` for RFC 1918's `10.0.0.0/8`, `172.16.0.0/12` and `192.168.0.0/16` and IPv6's unique local `fc00::/7`. `toString()` writes RFC 5952's form, and two addresses are `==` when they are one address, however each was written:

<!-- example ip-address: statements
import Sharp.Net.IpAddress;
import Sharp.Net.IpFamily;
-->
```csharp
IpAddress.parse("0:0:0:0:0:0:0:1").unwrap() == IpAddress.parse("::1").unwrap();   // true
IpAddress.parse("2001:DB8::1").unwrap().toString();                               // "2001:db8::1"
IpAddress.parse("10.0.0.7").unwrap().isPrivate();                                 // true
IpAddress.parse("127.0.0.1").unwrap().family == IpFamily.V4;                      // true
IpAddress.parse("example.com").ok();                                              // null
```

### Processes

Call `Process.run` to wait for a program, and `Process.start` to go on while it runs.

**`Process.start(program, arguments)` starts a program and returns while it runs,** where `Process.run` waits for it. The `ChildProcess` it gives writes the program's input with `writeInput(text)` and closes it with `closeInput()`. `readOutputLine()` gives the next line of the program's output without its line ending, waiting for it while the program runs, and `null` once the output has ended. `readOutput()` closes the input and gives the rest of the program's output, past the lines `readOutputLine()` gave, once it ends, and `readError()` gives everything it writes to its error output, once it ends. `wait(timeout)` closes the input, reads the program's output as it arrives, waits for the program to end and gives its exit code. Past `timeout`, a `Duration`, it ends the program as `Process.run` does and throws `IOException`, and `readOutput()` and `readError()` still give what the program wrote. With no `timeout` it waits as long as the program runs. `kill()` ends the program at once. The output is a pipe the code reads line by line or whole, and the error output goes to a temporary file, so a program that writes a lot of errors never waits for a reader. A `ChildProcess` runs through the `Process` that started it, so code that holds one has the effect `Process`:

<!-- example process-start -->
```csharp
// app/Echo.sharp
namespace App;

import Sharp.System.Process;
import Sharp.Time.Duration;

public class Echo
{
    public Echo(private Process process) { }

    public async string back(string line)
    {
        const cat = this.process.start("cat");
        await cat.writeInput(line);
        await cat.closeInput();
        await cat.wait(Duration.ofSeconds(5));   // past 5 seconds, it ends cat and throws IOException

        return await cat.readOutput();   // compiles: Echo holds a Process, so it has the effect Process
    }
}
```

<!-- example process-start -->
```csharp
// app/Module.sharp
namespace App;

module
{
    transient Echo = Echo;   // the standard library's module gives it the app's Process
}
```
<!-- run process-start
public ExampleRun(private Echo echo) { }
await this.echo.back("one line");   // "one line"
-->

### Zip archives

Open a ZIP archive with `ZipArchive.open(path)`, and make one with `ZipArchive.create(path)`.

**`ZipArchive`, in `Sharp.IO`, reads and writes a ZIP archive.** `ZipArchive.open(path)` opens one to read and to add to, and `ZipArchive.create(path)` makes a new one in place of any file at `path`. `list()` gives each entry's name in the archive's order, and `read(name)` gives an entry's text, or null when the archive has none. `write(name, text)` adds an entry from text and `addFile(file, name)` one from a file, each in place of an entry of that name, and `extractTo(directory)` writes every entry into a folder. A `ZipArchive` is `Disposable` (section 2), and the changes reach the file when its owner disposes it, as a `using` local does when its block ends. An archive with no entries is written too. Each member reads or writes files, so code that calls one has the effect `Files`. A failure throws `IOException` with the path and libzip's reason, as `ZipArchive.open: "report.csv" cannot be opened: Not a zip archive`:

<!-- example zip-archive -->
```csharp
// app/Export.sharp
namespace App;

import Sharp.IO.ZipArchive;

public class Export
{
    public void pack(string path, string report)
    {
        using archive = ZipArchive.create(path);
        archive.write("readme.txt", "Totals by month");
        archive.addFile(report, "data/report.csv");                       // compiles: Export has the effect Files
    }

    public string? readme(string path)
    {
        using archive = ZipArchive.open(path);
        return archive.read("readme.txt");
    }
}
```

<!-- example pure-interface -->
```csharp
// app/Formatter.sharp
namespace App;

public interface Formatter
{
    string format(string name);                                     // implementations must be pure
}
```

<!-- example pure-interface -->
```csharp
// app/Visitor.sharp
namespace App;

import Sharp.IO.Files;

public class Visitor
{
    public Visitor(private Files files) { }

    public string greet(string name) => "Hello, " + name.trim();    // pure: trim is a standard-library method
    public async void remember(string token) { await this.files.write("seen.txt", token); }   // has Files
}
```

<!-- example pure-interface -->
```csharp
// app/FileFormatter.sharp
namespace App;

import Sharp.IO.Files;

public class FileFormatter : Formatter
{
    public FileFormatter(private Files files) { }

    public string format(string name)
    {
        this.files.write("seen.txt", name);                         // compile error: format must be pure, and files.write has the effect Files
        return name;
    }
}
```

### Effects in tests

To replace an effect in a test, declare an `effect abstract class`, give it a real `effect class` and a fake class without `effect`, and take the abstract class in the constructor.

<!-- example guide-fake-effect -->
```csharp
import Illuminate.Support.Facades.Redis;

public effect abstract class SessionStore
{
    public abstract string? get(string key);
}

public effect class RedisStore : SessionStore
{
    public override string? get(string key) => Redis.get(key);
}

public class FakeStore : SessionStore
{
    public override string? get(string key) => "cart";
}
```

**An effect is an `effect abstract` class, which turns the effect into an object** that code holds and passes on. It is optional. It declares the members every object of the effect gives, and code that holds one has that effect by the type it holds, whatever object is behind it, which `uses` can declare by the class's name:

- **The real implementation is an `effect class` that extends it.** Its methods call plain PHP, like any other code, and only a module binding creates it (section 32). An `effect class` that isn't abstract extends an `effect abstract` class, so every effect has a boundary a test can fake.
- **A fake is a class that extends it without `effect`.** It is ordinary code that any code creates with `new`, as a unit test does to run the real class that holds the effect without reaching outside the program.

A static method of an effect class holds no object of it, so it has the effects of its body, as any static method has. A static `extern` method has no PHP# body, so it has the class's effect.

`effect` is a modifier only among a class's modifiers, so a parameter, a local or a property may be named `effect`.

<!-- example effect-class -->
```csharp
import Illuminate.Support.Facades.Redis;

public effect class MemoryStore { … }       // compile error: MemoryStore is an effect class, so it extends an abstract effect class that declares its members

public effect abstract class SessionStore
{
    public abstract string? get(string key);
}

public effect class RedisStore : SessionStore
{
    public override string? get(string key) => Redis.get(key);
}

public class FakeStore : SessionStore
{
    public override string? get(string key) => "cart";
}
```

The standard library's fourteen effects, listed above, are `effect abstract` classes, each in its file and namespace. Each real implementation is the `effect class` `System<Effect>` beside it, as `SystemHttp`, which the standard library's module binds (section 32). `Database` has one per database, `SystemPostgresDatabase`, `SystemMySqlDatabase` and `SystemSqliteDatabase`, and `Sharp.Testing` holds a fake of each effect, `Fake<Effect>`. A fake's constructor takes the results its methods return, in call order, or the state it reads, and it keeps each call in a public `List` a test reads: `new FakeHttp([response])` answers each request with the next response and keeps it in `sent`, `new FakeClock(instant)` reads the instant until `advance` or a `sleep` moves it, and `new FakeRandom(seed)` gives the same values on every run. A fake's member with no result left throws a `InvalidOperationException` that names the fake and the member. A project declares its own effects the same way.

`Random` gives two values of its own, worked out from `nextBytes` and `nextInt`, so each real and fake implementation has them. `newGuid()` gives a version 4 UUID as a `string`, lowercase with hyphens. `getString(choices, length)` gives `length` characters, each one of `choices` and each as likely as the next, and throws `ArgumentException` when `choices` is empty or `length` is negative.

### Events and the environment

Expect a method that emits to have the effect `Events`.

**`Events` is the effect of `emit`** (section 15). It is the one standard effect that is not an effect class: a method has it when its body emits, and no object carries it. A listener runs inside the `emit` that raised its event, under the standard library's dispatcher, so an exception it throws leaves that `emit`, and the listeners after it don't run, as with Symfony's dispatcher. Code that must keep going catches it around the `emit`.

**PHP# has no superglobals.** `$_SERVER`, `$_GET`, `$_POST`, `$_COOKIE`, `$_FILES`, `$_REQUEST`, `$_SESSION`, `$_ENV` and `$GLOBALS`, with or without `$`, fail as a typo does. Request data arrives as a parameter, such as a framework's `Request`. The process environment and the command-line arguments arrive as `Environment`, a standard effect class like `Clock` and `Random`:

- `string? variable(string name)` reads an environment variable, or gives null when it is not set.
- `Map<string, string> variables()` reads every environment variable, by name, on every call.
- `List<string> arguments()` gives the command-line arguments, starting with the script's name.
- `string currentDirectory()` reads the directory the process runs in on every call.
- `void changeDirectory(string path)` changes the directory the process runs in.
- `string require(string name)` reads an environment variable, and throws `ArgumentException` when it is not set, with the message `Environment.require: the environment variable "NAME" is not set`. A module binding calls it on the `Environment` it takes as a parameter (section 32).
- `int processorCount()` gives how many processors the machine has online, at least 1, and `string machineName()` gives its host name.

<!-- example environment -->
```csharp
// app/Deploy.sharp
namespace App;

import Sharp.System.Environment;

public class Deploy
{
    public Deploy(private Environment environment) { }

    public string region() => this.environment.variable("AWS_REGION") ?? "us-east-1";
    public string target() => this.environment.arguments()[1];   // throws ArgumentOutOfRangeException when no argument was passed
}
```

<!-- example environment -->
```csharp
// app/CheckoutController.sharp
namespace App;

import Illuminate.Http.Request;

public class CheckoutController
{
    public string host(Request request) => request.getHost();   // compiles: the request arrives as a parameter
    public string origin() => _SERVER["HTTP_HOST"];             // parse error
}
```

A module binds `Deploy`, and the standard library's module gives it the app's `Environment` (section 32):

<!-- example environment -->
```csharp
// app/Module.sharp
namespace App;

module
{
    transient Deploy = Deploy;   // every class that takes a Deploy gets one with the app's Environment
}
```
<!-- run environment
public ExampleRun(private Deploy deploy) { }
this.deploy.target();   // throws ArgumentOutOfRangeException
-->

`Deploy` holds an `Environment`, so it has that effect (see the rule on a class's effects below).

### Reading PHP's globals

Take `PhpGlobals` to share globals with plain PHP that reads them.

**Plain PHP that reads globals, such as a legacy page, shares them through `PhpGlobals`,** a standard effect class in `Sharp.Interop`, since PHP# has no `global` statement. Each member reads or writes the globals of the running request:

- `Any? get(string name)` reads the PHP global `name`, or gives null when it is not set.
- `void set(string name, Any? value)` writes the PHP global `name`.
- `Any? read(Superglobal which, string key)` reads `key` of a superglobal, or gives null when it is not set. `Superglobal`, in `Sharp.Interop`, has the cases `Server`, `Get`, `Post`, `Files`, `Request`, `Cookie`, `Env` and `Session`.
- `void write(Superglobal which, string key, Any? value)` writes `key` of a superglobal.
- `void include(string path)` runs a plain PHP file in the global scope, as PHP's `include` at the top of a script does, so the globals it reads are the ones `set` wrote, and a global it writes is what `get` reads afterwards. A file that cannot be read throws `IOException`.

<!-- example php-globals -->
```csharp
// app/LegacyPage.sharp
namespace App;

import Sharp.Interop.PhpGlobals;
import Sharp.Interop.Superglobal;

public class LegacyPage
{
    public LegacyPage(private PhpGlobals globals) { }

    public string render(string tenant)
    {
        this.globals.set("tenant", tenant);
        this.globals.write(Superglobal.Server, "HTTP_HOST", "shop.example");
        this.globals.include("legacy/header.php");   // the file reads $tenant and $_SERVER['HTTP_HOST']

        return this.globals.get("title") as string ?? "";   // a global the file wrote
    }
}
```

`LegacyPage` holds a `PhpGlobals`, so it has that effect.

### Effect objects

Take an effect object as a constructor or method parameter, and return it, like any value.

**An effect object is an ordinary type in a constructor, a method parameter and a return value:**

<!-- example effect-constructor -->
```csharp
public class TenantCache
{
    public TenantCache(SessionStore store) { }
}
```

<!-- example effect-parameter -->
```csharp
// app/Shop/Stamp.sharp
namespace App.Shop;

import Sharp.Time.Clock;

public class Stamp
{
    public string stampedWith(Clock clock) => clock.now().toString();   // compiles: the method has the effect Clock
}
```

- **A class's effects** are the effects it holds, directly or through its fields, or that its methods take, the effects of the plain PHP its methods call, and the events its methods emit. A method that calls an effect object it takes has that effect, as when it calls one it holds, and a caller that uses one a method returns has the effect at that call. The checker works them out from field, constructor and parameter types and from method bodies. Nothing is written down.
- **A `using` local carries its value's `dispose()`** (section 2). `Disposable.dispose()` lists no effects and an implementation may have any, so the method that declares `using transaction = new Transaction(connection);` has the effects of `Transaction`'s `dispose()`, as a written call of `dispose()` would, and a `using` of a pure `Disposable` adds none.
- **An effect object**, an object of an `effect class`, is created in a module binding (section 32), as often as its binding's lifetime decides, and passed on through constructors, method parameters and return values. Creating one anywhere else in PHP# code, or storing one in a static, is a compile error. Plain PHP creates one as it creates any object. A fake is created anywhere.

**Pure code** reaches no effect object, emits no event, and calls no plain PHP but what an `extern` line declares `uses none`. Pure limits only what code reaches outside the program, so a pure method may change its own object and its arguments. `readonly` after the parameters is what promises a method changes nothing, as in `T peek() readonly;`, and it holds every implementation to that (section 13). A `get` body has whatever effects its body has, and a read of the property carries them (section 6.1). Laws (section 28) reason only about pure code that changes nothing it was given, so a law that reaches a change is a compile error naming the method, and a law cannot see inside effect classes or plain PHP.

**A struct and an enum are pure** (sections 10 and 20). Each method, `get` body and operator of one, a data case's included, has no effects, as a value is the same wherever code reads it. A struct or an enum calls only plain PHP its `extern` line declares `uses none`. A struct method that calls an effect object parameter, or a plain PHP method whose line names an effect or says `uses any`, and an enum method that emits, is a compile error that names the member and the effect: "`Money.inEuros` has the effect `Http`, and a struct has no effects.", or "`Money.check` may have any effect, and a struct has no effects.". The work goes in a class that takes the value. Creating and throwing an exception is no effect, so a struct may validate its fields with a plain PHP validator declared `uses none`, and throw a `ArgumentException`:

<!-- example struct-plain-php -->
```php
namespace Vendor\Rules;

final class Validator
{
    public static function check(string $value): bool { return $value !== ''; }
}
```

<!-- example struct-plain-php -->
```csharp
// app/Stubs/Rules.sharp
namespace App.Stubs;

import Vendor.Rules.Validator;

extern Validator.check uses none;
```

<!-- example struct-plain-php -->
```csharp
// app/Sku.sharp
namespace App;

import Vendor.Rules.Validator;

public struct Sku
{
    public string code { get; init; }

    public bool isValid() => Validator.check(this.code);   // compiles: Validator.check is declared uses none
}
```

**Code without a body is pure unless it says `uses`.** This covers interface methods, abstract methods and function types, except the function type of a method's parameter, which takes on what each call passes (below). A declaration that overrides another is held to it: a sub-interface may narrow its parent's `uses`, and a `uses` that widens it is a compile error at the declaration. Every implementation is held to what the declaration allows, and so is each default of its parameters, which a call of the declaration that leaves the argument out runs:

<!-- example effectful-declarations: members -->
```csharp
public interface PaymentGateway
{
    Money quote(Cart cart);                          // implementations must be pure
    Charge charge(Cart cart) uses Http;              // implementations may reach Http, nothing else
}

public Function<Money(Offer)> priceOf { get; } = (offer) => Money.zero("USD");      // a pure function value
public Function<Charge(Cart) uses Http> charge { get; } = (cart) => new Charge();   // may reach Http
```

### Effects in function types

List a function type's effects inside its brackets, after the parameter types.

**A function type lists its effects inside its brackets,** after the parameter types, wherever the type is written:

<!-- example function-type-effects: members -->
```csharp
public Function<Charge(Cart) uses Http> charge { get; } = (cart) => new Charge();  // compiles
public Function<Charge(Cart) uses Http>? fallback { get; } = null;                  // compiles
public Map<string, Function<Charge(Cart) uses Http, Mail>> handlers { get; } = [:]; // compiles: Http and Mail are both effects
public Function<int(Function<int(int) uses Http>)> apply { get; } = (step) => 0;    // compiles
```

An implementation that calls plain PHP fits the declaration only through an `extern` line that names effects the declaration allows:

<!-- example extern-implementations -->
```csharp
// app/AudienceSync.sharp
namespace App;

public interface AudienceSync
{
    void sync(Contact contact) uses Http;
}
```

<!-- example extern-implementations -->
```csharp
// app/StripeGateway.sharp
namespace App;

import Stripe.StripeClient;

public class StripeGateway : PaymentGateway
{
    public Money quote(Cart cart) { … }
    public Charge charge(Cart cart) => StripeClient.charges().create(…);   // fits: StripeClient is declared Http
}
```

<!-- example extern-implementations -->
```csharp
// app/MailchimpSync.sharp
namespace App;

import Mailchimp.Mailchimp;

public class MailchimpSync : AudienceSync
{
    public void sync(Contact contact) { Mailchimp.lists().addListMember(…); }   // compile error
}
```

```text
`Mailchimp` has no `extern` line.
Declare it in a .sharp file, such as `extern Mailchimp uses any;`, and name its effects in place of `any` when you know them.
```

**`uses Events` lets an implementation emit:**

<!-- example emit-effect -->
```csharp
// app/OrderPaid.sharp
namespace App;

public event OrderPaid(int orderId, int total);
```

<!-- example emit-effect -->
```csharp
// app/Checkout.sharp
namespace App;

public interface Checkout
{
    async void complete(Order order) uses Events;                                      // implementations may emit, nothing else
}
```

<!-- example emit-effect -->
```csharp
// app/StoreCheckout.sharp
namespace App;

public class StoreCheckout : Checkout
{
    public async void complete(Order order) { await emit new OrderPaid(order.id, order.total); }  // fits: emit has the effect Events
}
```

**A method takes on the effects of each function it is given.** A parameter whose function type states no effects, as `f` in `map(Function<TResult(T)> f)`, has at each call the effects of the function that call passes. The method has its body's own effects plus those, and nothing is written, as a call to plain PHP takes on the effects of each lambda passed to it.

**Such a parameter runs only inside the call,** because the call's effects cover it only while the call runs. Storing it in a field, a collection or a new object, returning it, and capturing it in a lambda that escapes are compile errors that name the type to take instead: the type of the field or parameter that receives it when that type states effects, its own type with `uses none` when that type is pure, and otherwise its own type with `uses none` or with the effects it may have. Calling it, and passing it on to another method's function parameter, are allowed. A local may hold it, and the local is held to the same rules.

**A function type's own function parameter does the same.** In `Function<void(HttpContext, Function<void(HttpContext)>)>`, the inner `Function<void(HttpContext)>` states no effects, so a call of the value takes on the effects of the function it passes there, and the function the value holds runs that parameter only inside the call, under the rules above.

<!-- example function-type-parameters: members in Routes
import Sharp.Net.HttpContext;
private HttpContext context;
private bool answered = false;
public Routes(HttpContext context) { this.context = context; }
-->
```csharp
public void check(HttpContext context, Function<void(HttpContext)> next)
{
    if (!context.request.url.startsWith("/denied")) {
        next(context);
    }
}

public Routes group(string prefix, Function<void(HttpContext, Function<void(HttpContext)>)> filter, Function<void(Routes)> map)
{
    if (!this.answered && this.context.request.url.startsWith(prefix)) {
        filter(this.context, (HttpContext c) => map(this));          // compiles: next takes on the effects of the lambda, which are map's
    }
    return this;
}
```

### Routes

Map a web app's routes with `Routes` in its front's `main`.

The standard library's `Routes` maps a web app's routes this way, in its front's `main`:

<!-- example routes-in-main: members in Front
import Sharp.Async;
import Sharp.Net.HttpContext;
import Sharp.Net.HttpResponse;
import Sharp.Net.RoutePath;
import Sharp.Net.Routes;
module
{
    singleton Authorize = Authorize;
    singleton Orders = Orders;
}
public class Authorize
{
    public async HttpResponse check(HttpContext context, Function<Async<HttpResponse>(HttpContext)> next)
        => (context.request.headers["authorization"] ?? "").isEmpty() ? HttpResponse.statusCode(401) : await next(context);
}
public class Orders
{
    public HttpResponse show(HttpContext context, OrderRoute route) => HttpResponse.json(new OrderSummary(route.id, "widget"));
}
public struct OrderSummary
{
    public OrderSummary(public int id { get; }, public string name { get; }) { }
}
public struct HealthRoute
{
    public HealthRoute() { }
}
public Front(private Authorize authorize, private Orders orders) { }
-->
```csharp
public void main(HttpContext context)
{
    new Routes(context)
        .group("/orders", this.authorize.check, (Routes orders) => orders
            .get(Paths.order, this.orders.show))
        .get(Paths.health, (HttpContext c, HealthRoute route) => HttpResponse.text("ok"));
}

public struct OrderRoute
{
    public OrderRoute(public int id { get; }) { }
}

public static class Paths
{
    public static RoutePath<OrderRoute> order { get; } = new RoutePath<OrderRoute>("/orders/{id}");

    public static RoutePath<HealthRoute> health { get; } = new RoutePath<HealthRoute>("/health");
}
```

**Handlers and filters may be `async`.** The matched route's handler runs after `main` returns, not inside the `get` call: the server runs the matched route's groups' filters outermost first, then its handler, and awaits each, so `public async HttpResponse show(HttpContext context, OrderRoute route)` may await I/O. A filter's `next` is `Function<Async<HttpResponse>(HttpContext)>`, which the filter awaits, as `this.authorize.check` does above. A sync handler or filter stays sync, and the server awaits it as a call that completes at once.

**A route's path is declared once, as a `RoutePath<TRoute>`.** Its constructor takes the route's pattern, a whole path from `/` whose `{name}` segments each name a field of `TRoute`. `Routes.get`, `post`, `put`, `patch` and `delete` take it in place of a pattern string, so the value that registers a route also builds a link to it, and a redirect or a form never writes the route's path by hand. A group no longer joins its prefix to a route's pattern: a route inside `group("/orders", …)` is declared as `/orders/{id}`.

`path(route)` builds the link from a struct of the route's type. Each `{name}` segment takes that field's value, percent-encoded, and each other field of the struct that isn't null goes in the query string, in field order: `new RoutePath<CreateUser>("/users/{email}").path(new CreateUser("a b@c", 7))` is `/users/a%20b%40c?age=7`. `Paths.order.path(new OrderRoute(7))` is `/orders/7`. With no value, `path()` gives a pattern that has no `{name}` segment as it is, so `Paths.health.path()` is `/health`, and it throws `ArgumentException` for a pattern that has one: `` RoutePath `/users/{email}` fills `{email}` from a `Shop.CreateUser`: pass one to path ``.

A segment is one of four templates, which read a path as endpoint routing reads it. `{name}` takes one segment, and the field's type is its type constraint: a segment that doesn't read as the field's `int`, `float`, `bool` or backed enum matches no route, so the next route is tried, as `{id:int}` does, and no `:int` is written. `{name?}` is optional: its field must be nullable, and the path matches with or without the segment. `{**name}` takes the rest of the path, slashes included, so it is the last segment, and its field must be a `string`. `{name:regex(pattern)}` takes a segment that the pattern matches, or the route doesn't match:

- `new RoutePath<OrderRoute>("/orders/{id}")` with `int id` matches `/orders/7` and not `/orders/abc`.
- `new RoutePath<PostsRoute>("/posts/{page?}")` with `int? page` matches `/posts` and `/posts/2`.
- `new RoutePath<DocsRoute>("/docs/{**path}")` with `string path` matches `/docs/a/b/c` with `path` = `a/b/c`, and `/docs` with an empty `path`.
- `new RoutePath<TagRoute>("/tags/{slug:regex(^[a-z]+$)}")` matches `/tags/ab` and not `/tags/Ab1`.

### Route errors and groups

Group routes that share a path or a filter, and build a link with `path(route)`.

`path(route)` leaves out a `{name?}` segment whose value is null and keeps the slashes of a `{**name}` value: `new RoutePath<PostsRoute>("/posts/{page?}").path(new PostsRoute(null))` is `/posts`, and `new RoutePath<DocsRoute>("/docs/{**path}").path(new DocsRoute("a/b/c"))` is `/docs/a/b/c`.

`Routes.map(methods, path, handler)` registers one route for each method of a `List<HttpMethod>`, as `get` registers one for GET. `Routes.fallback(handler)` answers every request that no route answered, with the response its handler returns, and returns `void`, so no route can follow it. A path segment the field can't read matches no route, so it answers 404 where no other route or the fallback answers it. The 400 for a value the struct can't read stays for the values of the query and the body.

Each wrong template throws `ArgumentException`, from the constructor, naming the struct by its full name and what to write:

- A `{name}` segment that names no field of `TRoute`: `` RoutePath: `{slug}` names no field of `Shop.OrderRoute` ``.
- A `{name?}` segment on a field that isn't nullable: `` `{page?}` is optional, so `Shop.OrderRoute.page` must be nullable: write `int? page`. ``
- A `{**name}` segment that isn't last: `` `{**path}` takes the rest of the path, so it is the last segment. ``
- A `{**name}` segment on a field that isn't a `string`: `` `{**path}` is text: `Shop.FileRoute.path` must be a `string`. ``
- A constraint other than `regex(pattern)`, or a pattern that doesn't compile: `` RoutePath: `{id:int}` takes only `regex(pattern)` as a constraint, with a pattern that compiles, since the field's type is its other constraint ``.

A route registered inside a group whose pattern doesn't start with the group's prefix throws `ArgumentException` from the `Routes` call: `` RoutePath `/x/{id}` is in the group `/orders`: write it under `/orders` ``.

**A form post carries the page's antiforgery token.** A POST, PUT, PATCH or DELETE that is neither JSON nor carries a bearer token must hold the page's antiforgery token, or it answers 400, and `disableAntiforgery` is for a route that no signed-in browser calls.

A route group answers a browser's cross-origin requests through `Cors.allow(context, next, origins, methods, headers, maxAge)`, called from a filter method of the app's own, as `Routes.group` takes a filter. A request whose `Origin` header, named in any case, is one of `origins` is allowed: a preflight, an `OPTIONS` request that carries `Access-Control-Request-Method`, answers 204 with no body and does not call `next`, and every other request gets `next`'s response with `access-control-allow-origin` set to the request's origin and `vary: Origin` added. The preflight carries `access-control-allow-methods`, `access-control-allow-headers` and `access-control-max-age` as well. A request with no `Origin`, or one outside `origins`, gets `next`'s response with no CORS header. It never answers `*` and sends no `access-control-allow-credentials`, which an app adds itself when it needs it:

<!-- example cors-filter: members in Front
import Sharp.Async;
import Sharp.Net.Cors;
import Sharp.Net.HttpContext;
import Sharp.Net.HttpMethod;
import Sharp.Net.HttpResponse;
import Sharp.Time.Duration;
public Front() { }
-->
```csharp
public async HttpResponse cors(HttpContext context, Function<Async<HttpResponse>(HttpContext)> next)
    => await Cors.allow(context, next, ["https://app.example"], [HttpMethod.Get, HttpMethod.Post], ["content-type"], Duration.ofMinutes(10));
```

<!-- example function-effects: statements in Carts<T>
List<Cart> carts = [new Cart()];
private PaymentGateway gateway = new StripeGateway();
-->
```csharp
// in the standard library's List<T>
public List<TResult> map<TResult>(Function<TResult(T)> f);          // map takes on the effects of the f it calls

public Charge charge(Cart cart, Function<Cart(Cart)> prepare)
    => this.gateway.charge(prepare(cart));                            // Http, plus prepare's effects

public Holder keep(Function<string()> body)
    => new Holder(body);                                              // compile error: body can't be stored; take the Function<string() uses Environment> that Holder's constructor takes

carts.map(c => c.total);                                              // pure
carts.map(c => this.gateway.charge(c));                               // has Http
```

```text
`body` can't be stored in a new object: it takes on each caller's effects.
Take a `Function<string() uses Environment>`, whose type states the effects it may have.
```

### Effect caps

Write `uses` on a function type to limit what a function you take may do, as `uses none` for a pure one.

<!-- example guide-cap -->
```csharp
public class Tariff
{
    public int apply(int cents, Function<int(int) uses none> rate) => rate(cents);
}
```

**A parameter whose function type states its effects keeps them as a cap.** `Function<Charge(Cart) uses Http>` accepts a function with `Http` or no effects, and the method has `Http` from calling it. Such a parameter may be stored, returned and captured, as any function value may.

**`uses none` states that a function type is pure.** It is the empty effect list, and goes wherever a function type's `uses` goes. A parameter of `Function<int(int) uses none>` takes only a pure function, so passing it a function with an effect is a compile error at the call, and the method may store, return and capture it, as one whose type states effects. A function type without `uses` anywhere but a method's parameter or a function type's parameter is pure already, so `uses none` there says nothing new. `uses none` beside another effect, as in `uses none, Http`, is a compile error. `uses none` on a method, which is pure without `uses`, changes nothing, so it warns and compiles. An override's function parameter takes on each caller's effects wherever the parameter it overrides does, a plain PHP `callable` or `Closure` parameter included, because a call through the overridden method may pass a function with any effect.

<!-- example pure-function-parameters: statements
namespace App.Shop;
import App.Cart;
import App.PaymentGateway;
import App.StripeGateway;
Pricing pricing = new Pricing();
private Rates rates = new Rates();
public class Rates
{
    private PaymentGateway gateway = new StripeGateway();

    public int convert(int cents)
    {
        this.gateway.charge(new Cart());
        return cents;
    }
}
-->
```csharp
public class Pricing
{
    private Function<int(int)> rate = (cents) => cents;          // a field: no uses means pure, as today
    public int price(int cents) => this.rate(cents);

    public void setRate(Function<int(int) uses none> rate)
        => this.rate = rate;                                      // compiles: the type states it's pure

    public void apply(Function<int(int)> step)
        => this.rate = step;                                      // compile error: step takes on its caller's effects, so it can't be stored; take a Function<int(int) uses none>
}

pricing.setRate((cents) => cents * 2);                            // compiles: a pure lambda
pricing.setRate((cents) => this.rates.convert(cents));            // compile error: setRate takes a pure function, and this one has Http
```

The standard library's collection methods (section 12) take on the effects of their functions this way, so list code with pure functions stays pure, and laws (section 28) can reason about it.

**Plain PHP can run any function it is given,** as Laravel's `Collection.map(f)` and `Foundation.app().call(f)` do. So a call or a `new` of plain PHP has the effects its `extern` line lists, plus the effects of each lambda, method value and function value passed to it. A getter that passes `() => this.clock.now()` to a plain PHP method has the effect `Clock`, and `orders.map(o => this.db.save(o))` has the effect `Database` after `extern Collection uses none;`, so it fits `uses Database` and no `uses none`.

**Code with a body writes no `uses`.** Its effects enter through the constructor, through the plain PHP it calls, through the events it emits and through each function it is given, and its body and declaration show all four. The checker works out each method's effects, and its errors name them, as in "`Gauge.level` calls `Clock.now`, which has the effect `Clock`". A `uses` that names a function parameter, with or without a body, is a parse error that says to delete it.

## 30. Tuples

Write `[int count, string name]` for a few typed values that need no class.

A tuple groups a fixed number of typed values without declaring a class. It is written in square brackets, as a list literal is. Each element is declared type first, as everywhere in PHP#.

<!-- example tuples: statements in Order
public class Date { }
private Money total = new Money(500, "USD");
private int count = 2;
private Date since = new Date();
Order order = new Order();
-->
```csharp
public [Money total, int count, Date since] summarize() { return [this.total, this.count, this.since]; }

const [total, count, since] = order.summarize();     // unpack
const summary = order.summarize();
summary.total;                                        // read by name

public [Money, int] totals() { return [this.total, this.count]; }   // compiles: element names are optional
const [money, items] = order.totals();                              // unpack an unnamed tuple
```

- **A tuple can have any number of elements.**
- **Names are optional in a tuple type.** `[Money, int]` compiles.
- **A named element that holds a function is called by its name,** as a property that holds one is (section 14): `entry.twice(2)` on a `[Function<int(int)> twice, string name]` runs the element's function, checked by its function type.
- **A list literal becomes a tuple** when the declared type is a tuple, whatever its elements are: an element a lambda gives, as `[data, media.values().map((Media r) => Reference.copy(r))]`, and a literal a lambda returns through a generic method into a declared tuple. A tuple a `Map` holds stays one through `get(k) ?? throw`, so `const [tag, named, value] = tags.get(k) ?? throw …` unpacks it.
- **Map entries are tuples:** `for (const [key, plan] of plans)`.

## 31. Expected failures as values

Return a `Result` for an expected failure, and throw only for a bug.

An expected failure, such as a declined card, is returned as a value. An exception means a bug, and it fails loudly. A method throws `ArgumentException` for an argument that breaks the precondition it states, and `InvalidOperationException` for a call its object's state doesn't allow, as `unwrap()` of an `Err` does (section 23).

<!-- example result-enum: members -->
```csharp
public enum Result<out T, out TError : Error>
{
    case Ok(T value);
    case Err(TError error);                       // Err, so the case never shares a name with the Error interface
}

public Result<Order, PaymentError> charge(Cart cart) => new CheckoutGateway().charge(cart);
```

`Result` is an ordinary enum with data from the standard library, so `match`, `is` and the exhaustive-case check work on it unchanged.

**A case of `Result` is the type `Result<Order, PaymentError>.Ok`.** `Result.Ok(…)` and `Result.Err(…)` take their type arguments from their arguments and from the declared type their result goes into, as `checkout` below does. A type argument that neither fixes is written on the enum, as in `Result<int, PaymentError>.Ok(5)`. A pattern names the bare case, as in `Result.Ok(Order order)`, and takes the type arguments of the value it tests.

**`try` passes a failure up to the caller.** If the call returns `Err`, the enclosing method returns an `Err` holding the same error immediately. Otherwise `try` gives the `Ok` value.

- **The returned `Err` takes the type arguments of the enclosing method's `Result`,** and it is `==` to the `Err` it holds the error of. An operand whose error type doesn't fit the method's error type is a compile error that names both.
- **`try` is a prefix operator with `!`'s precedence.** A member read and a call bind tighter, so `try this.gateway.charge(cart)` passes up the call's failure, and parentheses read a member of the `Ok` value.
- **The operand is any `Result` expression,** and `try` stands anywhere an expression can, a lambda that returns a `Result` included. In a computed property whose type is a `Result`, `try` returns the failure from the property's getter.

<!-- example try-propagation: members
private CheckoutGateway gateway = new CheckoutGateway();
private Cart cart = new Cart();
-->
```csharp
public Result<Receipt, PaymentError> checkout(Cart cart)
{
    const order = try this.gateway.charge(cart);      // Order, or return the failure here
    return Result.Ok(order.receipt());
}

public Result<int, PaymentError> total(Cart cart) => Result.Ok((try this.gateway.charge(cart)).total);   // a member of the Ok value

public Result<int, PaymentError> cartTotal => Result.Ok((try this.gateway.charge(this.cart)).total);   // the getter returns the failure
```

### Reading and discarding a `Result`

Read a `Result` with `match`, `ok()` or `unwrap()`.

**`ok()` and `unwrap()` read the `Ok` value without a `match`,** as Rust's `Result::ok` and `Result::unwrap` do. `ok()` gives the `Ok` value, or null for an `Err`. `unwrap()` gives the `Ok` value, and an `Err` throws `InvalidOperationException` with the error's `message`, since code that unwraps states that the failure can't happen.

<!-- example result-ok-unwrap: statements -->
```csharp
Result<int, PaymentError>.Ok(8080).ok();                       // 8080
Result<int, PaymentError>.Err(PaymentError.Expired).ok();      // null
Result<int, PaymentError>.Ok(8080).unwrap();                   // 8080
Result<int, PaymentError>.Err(PaymentError.Expired).unwrap();  // throws: "card expired"
```

**A statement that discards a `Result` is a compile error,** as Rust's `#[must_use]` on `Result` warns, since the failure it holds would be lost. A `Result` kept in a variable, passed up with `try` or matched is never refused.

<!-- example discarded-result: members
private CheckoutGateway gateway = new CheckoutGateway();
-->
```csharp
public void pay(Cart cart)
{
    this.gateway.charge(cart);                        // compile error: `this.gateway.charge` returns a Result: handle it with try, match, ok() or unwrap()
}
```

**Every `parse` returns `Result<T, ParseError>`,** as Rust's `str::parse` does, since bad input is an expected failure. It holds for the standard library's, as `Int.parse` and `DateTime.parseLocal`, for `Json.parse<T>`, `Query.parse<T>` and `typeof(T).parse`, and for the `parse` of every struct, class and family (section 10). `ParseError : Error` holds `fields`, a `Map<string, string>` from each bad part's path to its problem, `""` for a whole value, and its `message` joins them: `"customerId: expected int, got string 'abc'; plan_code: missing"`. No `parse` has a `tryParse` beside it, so `ok()` gives the value or null. A member that builds a value from outside input that can be malformed returns `Result<T, ParseError>`: `parse` for a typed value, `decode` for an encoding. A member whose input can't be malformed returns its value and isn't named `parse`. A constructor checks its arguments as preconditions and throws.

<!-- example parse-result: members
private Renewals orders = new Renewals(new Order());
-->
```csharp
public string? amountError(string input) => match (Decimal.parse(input)) {
    Result.Ok(Decimal amount) => null,
    Result.Err(ParseError error) => error.message,
};

internal Result<Order, ParseError> order(Map<string, Any?> payload)
{
    const request = try RenewRequest.parse(payload);
    return Result.Ok(this.orders.renew(request));
}
```

<!-- example parse-result-reads: statements
string text = "x";
string input = "12";
-->
```csharp
const port = Int.parse("8080").unwrap();     // 8080
const maybe = Int.parse(text).ok();          // null
Int.parse(input);                            // compile error: `Int.parse` returns a Result: handle it with try, match, ok() or unwrap()
Int.tryParse(input);                         // compile error: Method `Int.tryParse` does not exist, and `Int.parse(…).ok()` gives `int?`
```

### Exceptions and `Error`

Write `try` and `catch` where a plain PHP exception reaches your code.

<!-- example guide-try-catch -->
```csharp
import PDOException;
import Sharp.Data.Database;

public class Signups
{
    public Signups(private Database database) {}

    public async bool add(string email)
    {
        try {
            await this.database.execute("INSERT INTO signups (email) VALUES (?)", [email]);
            return true;
        } catch (PDOException failure) {
            return false;
        }
    }
}
```

`try`/`catch` blocks remain for exceptions, which are now mostly limited to the edges, such as wrapping a plain PHP exception.

Methods declare no thrown exceptions, and the checker never reports an undeclared one.

**Every failure type implements `Error`,** a standard-library interface. One handler can then render any failure, such as an API turning it into an RFC 9457 response.

```text
// in the standard library's Sharp
public interface Error { string message { get; } }
```

<!-- example error-interface -->
```csharp
// app/PaymentError.sharp
namespace App;

public enum PaymentError : Error
{
    case Declined(string reason);
    case Expired;
    public string message => match (this) {
        PaymentError.Declined(string reason) => reason,
        PaymentError.Expired => "card expired",
    };
}
```

**Inside `.sharp` files, a bare `Error` means this interface by default,** and an import or a class of the file's own namespace named `Error` shadows it, as it shadows every default name (section 23). PHP's global engine class `Error` is never named in PHP# code, so an import of it is a compile error. The standard library alone imports it, to state its members' effects on an `extern` line (section 29).
- **Bugs are caught as `Throwable`,** so `catch (Error failure)` is a compile error that names `Throwable`. Engine subclasses such as `TypeError` keep their names.

**A program's `main` may return `Result<ExitCode, TError>`.** Its `Ok(code)` exits with that code, and its `Err(error)` writes `Error: ` and `error.message` to standard error and exits 1, so a `try` in `main` ends the program with the failure it passes up (section 27).

## 32. Modules

Write a `Module.sharp` in a namespace folder to say how the app builds that namespace's objects.

A module says how the app builds its objects. Each namespace folder may hold `Module.sharp`, a `module { … }` declaration with no name, because its namespace names it. `Module` is a reserved file name.

**A module declares services** with `singleton`, `scoped` and `transient`:

<!-- example module-services -->
```csharp
// app/Shop/Module.sharp
namespace App.Shop;

import App.Mail.Mailer;
import App.Mail.SmtpMailer;
import App.Mail.QueueMailer;
import App.Pricing.PriceRule;
import App.Pricing.TaxRule;
import App.Pricing.DiscountRule;
import App.Cache.RedisStore;
import App.Cache.SessionStore;
import Sharp.System.Environment;

module
{
    singleton Mailer = SmtpMailer;                                             // every class that takes a Mailer gets the SmtpMailer
    singleton Mailer for SendReceipt = QueueMailer;                            // SendReceipt gets a QueueMailer instead
    singleton List<PriceRule> = [TaxRule, DiscountRule];                       // a class that takes a List<PriceRule> gets both
    singleton SessionStore(Environment environment) = new RedisStore(environment.require("REDIS_URL"));   // an effect object, created here as its singleton lifetime decides
    transient SendReceipt = SendReceipt;                                       // a class binds to itself, so PHP# creates it
}
```

- **A binding's value is a class or one expression.** A class, such as `SmtpMailer`, is built through its main constructor (section 9.1). A class binds to itself to be created, as `SendReceipt` does.
- **A binding names the services it needs as parameters, and its value is one expression over them.** The container passes each parameter the service bound to its type, so the `SessionStore` above gets the app's `Environment`, which the standard library's module binds to `SystemEnvironment` for every namespace. An expression is for a value no binding gives, such as `RedisStore`'s URL.
- **A module stays declarative:** one expression per binding, and no statements, loops or methods.
- **An effect object is created in a module binding** (section 29). The binding's lifetime decides how often one is created, and the container passes it to classes through their constructors. A module binds an effect to its real implementation, as the standard library's binds `Http` to `SystemHttp`, and a test module binds a fake in its place, as `singleton Clock = new FakeClock(instant);`. A test module may bind a real effect instead, as `singleton Database = new SystemSqliteDatabase(":memory:");`, and its tests run on the real one. A test that reaches a real effect its test module doesn't bind is the compile error `real-effect-in-test`, whether it reaches it through a class it takes, `TestServer` or an event.
- **A module also states the laws that span its classes** (section 28), **and lists the namespaces its code imports from** (below).
- **A class a module binds reaches code only through injection,** a constructor or a method parameter, or a value PHP# code returns. A plain PHP call, a function or a method of a plain PHP class, whose result is such a class, or whose result PHP# code narrows to one with `as` or `is`, is a compile error: "`StoreService` is bound in `App.Shop`'s module, so it reaches code through a constructor or a parameter." So a service locator, as Laravel's `app(StoreService::class)`, never hands PHP# code a bound class, and every one the code holds is the container's. The one exception is the expression of the binding that binds a plain PHP class, where a framework's object enters the container: `scoped Request = Foundation.request();` compiles, and the same call anywhere else stays an error.
- **A namespace whose `Module.sharp` binds its children's classes is the app's composition root, so code its children share lives in a child namespace, never in the root,** because the root imports every child and no namespace may import it back. The root's module imports each class it binds, and no two namespaces import each other (section 23). So `Flags`, which `App.Mail.FlaggedMailer` takes and `App`'s module binds, is `App.Features.Flags`, never `App.Flags`:

<!-- example composition-root -->
```csharp
// app/Features/Flags.sharp
namespace App.Features;

public class Flags
{
    private List<string> on = ["queue"];

    public bool enabled(string name) => this.on.contains(name);
}
```

<!-- example composition-root -->
```csharp
// app/Mail/FlaggedMailer.sharp
namespace App.Mail;

import App.Features.Flags;          // compiles: App.Mail imports App.Features, never App

public class FlaggedMailer : Mailer
{
    public FlaggedMailer(Flags flags) { }
}
```

<!-- example composition-root -->
```csharp
// app/Module.sharp
namespace App;

import App.Features.Flags;
import App.Mail.Mailer;
import App.Mail.FlaggedMailer;

module
{
    singleton Flags = Flags;
    singleton Mailer = FlaggedMailer;
}
```

### Lifetimes and scopes

Bind a service `singleton` to live as long as the app, and `scoped` to live for one request.

**The host defines each lifetime.** A `singleton` lives as long as the host runs the app. A `scoped` binding lives for one scope, which the host starts and ends, such as one HTTP request, one queued job or one console command run. A `transient` binding is created each time a class needs one. A host builds every `singleton` its program's class reaches through the bindings it takes when it starts, so one that can't be built fails the start with its error, and a `scoped` or `transient` binding is built only in its scope. A host that serves requests also builds every `singleton` its `Logger` reaches, since it logs each throw that escapes `main` through it.

**A request's scope holds its `HttpContext`.** The standard library binds `scoped HttpContext`, and php-http puts each request's context in the scope it opens for the request before the container builds the front controller, so a `scoped` or `transient` service takes the request in its constructor, as `scoped CurrentUser(HttpContext context) = new CurrentUser(context);`. A `singleton` that takes it is the captive-service error, and a scope outside a request holds no context, so building one there throws `Sharp\ContainerError`. An app that serves tenants by host binds a `TenantStore<Tenant>`, an effect whose `async find(host)` gives the tenant or null, and that binding alone serves `Tenant` as a scoped service: php-http awaits the store's `find` for each request's host before it builds the request's services, so each scoped service that takes the tenant serves that tenant alone. An app that binds a `TenantStore` has php-http await its `find` on every request, as Finbuckle's middleware resolves on every request, so a `find` that throws fails every request of that app. A host with no tenant answers 404 only where the request's services take the tenant: building one throws `BadHttpRequestException`. A module's own binding of `Tenant`, a `TenantStore` of another tenant type, and a second store in one module or in two base modules are compile errors. Code outside a request, as a job, runs its work for one tenant in `Tenants.run<Tenant>(tenant, body)`, a new scope that already holds `tenant` as the service of `Tenant`, whichever subclass it is. A module binds `singleton TenantStore<Tenant> = AppTenants;` and `scoped Database(Tenant tenant) = new SystemPostgresDatabase(tenant.connection);`.

**A host starts and ends each scope with `Scope.run(body)`.** While `body` runs, each `scoped` service it builds lives until `body` returns or throws, and is then disposed if it is `Disposable`, newest first. `Scope.run` awaits `body` in a new scope and returns its result, and has `body`'s effects (section 29). PHP's own request is the default scope, so the CLI needs no call. php-http runs each HTTP request in a scope of its own, and a long-running process wraps each other unit of work in it, such as a queued job, as `Jobs.work` does (section 15). Plain PHP calls it as `\Sharp\Scope::run(fn () => …)`, and the call runs to its end.

<!-- example host-scope -->
```csharp
// app/Jobs/Worker.sharp
namespace App.Jobs;

import Sharp.Jobs.Jobs;
import Sharp.Jobs.WorkOptions;
import Sharp.System.ExitCode;

public class Worker
{
    public Worker(private Jobs jobs) { }

    public async ExitCode work() => await this.jobs.work(new WorkOptions());   // each job gets its own scoped services
}
```

**The container disposes the services it keeps.** When a scope ends, each `scoped` service it built that is `Disposable` (section 2) is disposed, newest first, so a service is disposed before the services it needs, as nested `using` locals are. A throw in `body` still disposes them, and what a `dispose()` throws takes the pending throw as its previous, as in a `finally` block. PHP's request is the default scope: it ends when the request does, and each `Disposable` singleton is disposed after it, newest first. A `transient` service is the class's that takes it, so a class that takes a `transient` `Disposable` owns it, and must be `Disposable` itself to dispose it: anything else is a compile error at the binding. A `scoped` database gives its connection back this way: `SystemPostgresDatabase`, `SystemMySqlDatabase` and `SystemSqliteDatabase` are `Disposable`, and `Database` isn't.

<!-- example scoped-disposable -->
```csharp
public class Connection
{
    public void begin() { }

    public void rollBackUnlessCommitted() { }
}

public class Transaction : Disposable
{
    private Connection connection;

    public Transaction(Connection connection)
    {
        this.connection = connection;
        this.connection.begin();
    }

    public void dispose() { this.connection.rollBackUnlessCommitted(); }
}
```

<!-- example scoped-disposable-module
public class Connection
{
    public void begin() { }

    public void rollBackUnlessCommitted() { }
}

public class Transaction : Disposable
{
    public Transaction(private Connection connection) { connection.begin(); }

    public void dispose() { this.connection.rollBackUnlessCommitted(); }
}
-->
```csharp
// app/Module.sharp
namespace App;

module
{
    scoped Connection = Connection;
    scoped Transaction = Transaction;   // disposed when its scope ends, newest first
}
```

### Scopes and environment modules

Open a scope around the work that needs its own `scoped` objects.

**A scope follows the call chain that opened it: everything `body` awaits, and every call it starts under `Async.parallel`, builds from it, and no other chain does.** A fiber started inside `Scope.run` belongs to that scope, and a `Scope.run` inside a fiber is that fiber's own, so code on another fiber never builds from it. A `scoped` service resolved after its scope ended throws `Sharp\ContainerError`.

<!-- example scope-fibers -->
```csharp
// app/Mail/Module.sharp
namespace App.Mail;

module
{
    scoped Mailer = SmtpMailer;   // each scope builds its own; a lookup of App\Mail\Mailer starts at App.Mail
}
```

<!-- example scope-fibers -->
```php
<?php
// A plain PHP event loop, such as Revolt's, runs each request in a fiber of its own.
function serve(\Sharp\Container $container): void
{
    $request = new \Fiber(fn () => \Sharp\Scope::run(function () use ($container): void {
        $first = $container->get('App\Mail\Mailer');           // the fiber's scope builds it
        \Fiber::suspend();
        $again = $container->get('App\Mail\Mailer');           // the same object: the fiber still runs in its scope
        echo $first === $again ? "one Mailer\n" : "two Mailers\n";
    }));
    $request->start();
    $container->get('App\Mail\Mailer');                         // the request's own scope builds another
    $request->resume();
}
```

A binding's expression runs each time its lifetime needs a new service, so a choice made while the app runs is one expression:

<!-- example scoped-binding
namespace App.Shop;

import App.Flags.FeatureFlags;
import App.Mail.Mailer;
import App.Mail.QueueMailer;
import App.Mail.SmtpMailer;
-->
```csharp
// app/Shop/Module.sharp
module
{
    singleton FeatureFlags = FeatureFlags;
    transient QueueMailer = QueueMailer;
    transient SmtpMailer = SmtpMailer;
    scoped Mailer(FeatureFlags flags, QueueMailer queue, SmtpMailer smtp) = flags.enabled("queue-mail") ? queue : smtp;   // runs once per request, job or command
}
```

<!-- example module-errors: alone
namespace App.Shop;

import App.Mail.Mailer;
import App.Mail.SmtpMailer;
import App.Pricing.TaxRule;
-->
```csharp
// app/Shop/Module.sharp
module
{
    let fallback = new SmtpMailer();   // compile error: a module holds no statements; give a binding one expression
    singleton Mailer = TaxRule;        // compile error: TaxRule is not a Mailer
}
```

**A nested namespace's module overrides its parent's services.** A test or environment module overrides with `module : App.Shop { … }`, and the compiler checks every environment's set of services: the base modules under all of that environment's modules at once.

- **An environment module is `Module.<Environment>.sharp`** beside the `Module.sharp` it overrides, such as `Module.Production.sharp`. `SHARP_ENV` picks it.
- **A test module is declared in the test file that uses it,** with the same header. While a test of that file runs, its services are the test module's over the base modules, with no environment module, which is the set the compiler checks. A test class takes its services in its main constructor, and each test gets a new test object whose services come from the test module over the base modules.
- **A PHPUnit test class is not PHP# code.** A PHP# file that imports PHPUnit is a compile error, "PHP# tests use `[Test]` and `Expect`, not PHPUnit.", and `sharp convert` moves a PHPUnit test class of a plain PHP file to the `[Test]` form. One in a PHP# file is moved by hand.

<!-- example environment-module -->
```csharp
// app/Shop/Module.Production.sharp
namespace App.Shop;

import App.Mail.Mailer;
import App.Mail.QueueMailer;

module : App.Shop
{
    singleton Mailer = QueueMailer;                                            // in production, replaces App.Shop's SmtpMailer
}
```

<!-- example test-module -->
```csharp
// tests/Shop/CheckoutTest.sharp
namespace App.Shop;

import App.Mail.Mailer;
import Sharp.Testing.Expect;
import Sharp.Testing.Test;
import Tests.Fakes.FakeMailer;

module : App.Shop
{
    singleton Mailer = FakeMailer;                                             // the tests in this file get a FakeMailer
}

public class CheckoutTest
{
    public CheckoutTest(private Checkout checkout, private Mailer mailer) { }

    [Test]
    public void sendsTheReceipt()
    {
        this.checkout.pay("ada@example.com");
        Expect.that(this.mailer.sent == ["ada@example.com"]);
    }
}
```

### Missing services and `imports`

Bind every service a constructor takes that PHP# cannot create itself.

**A missing or mistyped service is a compile error.** PHP# creates the classes a module binds, the classes that declare an `on` method (section 15), and the test classes of a test folder, each through its main constructor (section 9.1). Every parameter of their constructors, and every binding parameter, needs a binding in the module of its namespace or of a namespace above it. A library's class has no folder in the project, so its parameters start at the module that binds it. The compiler checks every such class, whether or not another class takes it. A class no module binds is ordinary code, created with `new`, such as `Money`.

<!-- example missing-service -->
```csharp
// app/Shop/Checkout.sharp
namespace App.Shop;

import App.Mail.Mailer;
import App.PaymentGateway;

public class Checkout
{
    public Checkout(Mailer mailer, PaymentGateway gateway) { }
}
```

<!-- example missing-service
namespace App.Shop;

import App.Mail.Mailer;
import App.Mail.SmtpMailer;
-->
```csharp
// app/Shop/Module.sharp
module
{
    singleton Mailer = SmtpMailer;
    transient Checkout = Checkout;   // compile error: Checkout needs a PaymentGateway, and no module binds one
}
```

**A module lists the namespaces its code imports from** on one `imports` line. An import of any other namespace is a compile error at the import, which names the namespace and its list.

<!-- example module-imports -->
```csharp
// app/Tenant/Store/Module.sharp
namespace App.Tenant.Store;

module
{
    imports App.Shop.Loyalty, App.Shop.Records, Illuminate.Support;
}
```

<!-- example module-imports -->
```csharp
// app/Tenant/Store/StoreService.sharp
namespace App.Tenant.Store;

import App.Shop.Loyalty.Member;         // compiles
import Illuminate.Support.Facades.DB;   // compiles: Illuminate.Support lists every namespace below it
import App.Shared.Ledger.Entry;         // compile error: App.Tenant.Store imports only App.Shop.Loyalty, App.Shop.Records and Illuminate.Support

public class StoreService { … }
```

- **The line is optional.** A namespace with no `imports` line imports from any namespace.
- **A list covers its namespace and every namespace below it.** A namespace below may list its own imports, and an import must then pass every list above it. So an entry a list above leaves out allows nothing, and is a compile error on that entry: "`{name}` is outside `{parent}`'s list, so this entry allows nothing."
- **Listing a namespace lists every namespace below it.**
- **A namespace always imports from itself, and from every namespace below the namespace that lists,** so under `App.Tenant.Store`'s list, `App.Tenant.Store.Checkout` imports from `App.Tenant.Store.Receipts`.
- **`Sharp`, the standard library, is always imported and never listed.** A plain PHP library is listed by its namespace, as `Illuminate.Support` is.
- **A class in PHP's root namespace, as `PDOException` or `TypeError`, is imported with no entry,** since that namespace holds no PHP# code a list could order.
- **A name written in full in code counts as an import,** so `App.Shared.Ledger.Entry.record()` is refused as `import App.Shared.Ledger.Entry;` is.
- **A list allows imports and never makes a cycle.** Whatever the lists say, no two namespaces import each other in the imports the code writes (section 23).
- **A listed name that names no namespace is a compile error,** as an import of an unknown name is.

<!-- example module-imports-errors -->
```csharp
// app/Shop/Records/Module.sharp
namespace App.Shop.Records;

module
{
    imports App.Tenant.Store, App.Shared.Ledgr;        // compile error: App.Shared.Ledgr names no namespace
}
```

A module's `imports` line limits its namespaces' production files. Production code can't use a class a test file declares.

<!-- example test-file-reach -->
```csharp
// app/Shared/Entitlements/Module.sharp
namespace App.Shared.Entitlements;

module
{
    imports App.Shared.Ledger;
}
```

<!-- example test-file-reach -->
```csharp
// tests/Feature/Entitlements/InheritedActionOwnersTest.sharp
namespace App.Shared.Entitlements;

import Tests.Lib.TenantTestCase;   // compiles: the list limits production files

public class InheritedActionOwnersTest : TenantTestCase { … }
```

<!-- example test-file-reach -->
```csharp
// app/Shared/Billing/Invoice.sharp
namespace App.Shared.Billing;

import Tests.Lib.TenantTestCase;   // compile error: Production code can't use `TenantTestCase`, a test file's class.

public class Invoice { … }
```

<!-- example test-file-reach -->
```csharp
// app/A/Billing.sharp
namespace App.A;

public class Billing
{
    public int total() => new FakeOwners().count();   // compile error: the same error
}
```

**The container implements PSR-11,** so any framework's container can ask PHP#'s container for a PHP# class. The language never depends on a framework. `get(id)` and `has(id)` look for a binding in the module of the id's own namespace first, then in each namespace above it, as a constructor parameter's lookup starts at its class's namespace. So `get('App\Mail\Mailer')` reads `App.Mail`'s module, then `App`'s, and never `App.Shop`'s, and `has('App\Mail\Mailer')` is false when only `App.Shop`'s module binds `Mailer`.

## 33. Views

Write a view as a `.sharphtml` file of markup, with its members in one `@code { }` block.

A view is a `.sharphtml` file: markup, then at most one `@code { }` block of members. It compiles to a PHP# class named for the file, in its folder's namespace, that implements `Sharp.Text.Component`, whose `Html render()` builds the page. A view is a class, so another view or a `.sharp` file calls it, and every check of the language, types and visibility included, reads it.

<!-- example view-order-list
namespace App.Web;

public final class Order
{
    public Order(internal string number { get; }) {}
}
-->
```sharphtml
@* app/Web/OrderList.sharphtml *@
<Page title="Orders">
  @if (this.orders.isEmpty()) {
    <p>No orders yet.</p>
  } else {
    <table>
    @for (const order of this.orders) {
      <OrderRow order=@order />
    }
    </table>
  }
  <a href="/orders/export">Export</a>
</Page>

@code {
    [Parameter] public List<Order> orders { get; init; }
}
```

`OrderRow` and `Page` are views too:

<!-- example view-order-list -->
```sharphtml
@* app/Web/OrderRow.sharphtml *@
<tr><td>@this.order.number</td></tr>

@code {
    [Parameter] public Order order { get; init; }
}
```

<!-- example view-order-list -->
```sharphtml
@* app/Web/Page.sharphtml *@
<!doctype html>
<html><head><title>@this.title</title></head>
<body>@this.content</body></html>

@code {
    [Parameter] public string title { get; init; }
    [Parameter] public Html content { get; init; }
}
```

- **`@expr` prints a value.** `@this.title`, `@order.number` and `@(a + b)` print a `string`, an `int`, a `float` or an `Html`. A `string` is escaped. Any other type is a compile error that names the type and says to format the value into a `string` first.

<!-- example view-refused
namespace App.Web;

public final class Order
{
    public Order(internal string number { get; }) {}
}
-->
```sharphtml
@* app/Web/Created.sharphtml *@
@import Sharp.Time.Date;
<p>@this.createdAt</p>   @* compile error: A view prints `string`, `int`, `float` or `Html`, and `this.createdAt` is `Date`. *@

@code {
    [Parameter] public Date createdAt { get; init; }
}
```

<!-- example view-refused -->
```sharphtml
@* app/Web/Total.sharphtml *@
<p>@this.totl</p>   @* compile error: Property `Total.totl` does not exist. *@

@code {
    public int total => 1;
}
```

### View control flow and components

Write `@if`, `@for` and `@match` around markup.

- **`@if`, `@else`, `@for (const … of …)` and `@match` are PHP#'s statements,** with markup in their blocks. `@* … *@` is a comment.
- **A capitalized tag is a component,** found through the file's imports like any class, and `@import Name.Space;` imports one. Every other tag is an HTML element.
- **A `[Parameter]` property is a component's input.** It is written `{ get; init; }`, and it is required unless it has a default. A parameter of type `Html` named `content` receives the markup written inside the tag. A missing parameter and a value of another type are compile errors at the tag.

<!-- example view-refused -->
```sharphtml
@* app/Web/OrderRow.sharphtml *@
<tr><td>@this.order.number</td></tr>

@code {
    [Parameter] public Order order { get; init; }
}
```

<!-- example view-refused -->
```sharphtml
@* app/Web/Missing.sharphtml *@
<table><OrderRow /></table>   @* compile error: Too few arguments provided for method `App.Web.OrderRow.__construct`. *@
```

<!-- example view-refused -->
```sharphtml
@* app/Web/Wrong.sharphtml *@
<table><OrderRow order=@this.title /></table>   @* compile error: Invalid argument type for argument #1 of `App.Web.OrderRow.__construct`: expected `App.Web.Order`, but found `string`. *@

@code {
    public string title => "x";
}
```

<!-- example view-refused -->
```sharphtml
@* app/Web/Title.sharphtml *@
<p>x</p>

@code {
    [Parameter] public string title { get; set; }   // compile error: A `[Parameter]` property is written `{ get; init; }`, so a caller sets it once: write `public string title { get; init; }`.
}
```

- **`Html` is a final class.** `Html.raw(string)` takes only a string literal, so no value a user wrote prints unescaped, and `Html.escape`, `Html.unescape`, `Html.decodeEntities` and `Html.stripTags` stay.

<!-- example view-refused -->
```sharphtml
@* app/Web/Comment.sharphtml *@
<p>@Html.raw(this.comment)</p>   @* compile error: `Html.raw` takes a string literal, so no text a user wrote prints unescaped. *@

@code {
    [Parameter] public string comment { get; init; }
}
```

- **An element's attributes are typed from the HTML standard's element table.** A name the element does not have is a compile error, `data-*` and `aria-*` take a `string`, a boolean attribute takes a `bool` or no value, and `href`, `src` and `action` take a `Url`, or a literal whose scheme is not `javascript`, `data` or `vbscript`. A `string` that is not a literal is a compile error that names `Url.parse`, which gives an `Err` for those three schemes too.

<!-- example view-refused -->
```sharphtml
@* app/Web/Colour.sharphtml *@
<div colour="red">x</div>   @* compile error: `<div>` has no attribute `colour` in the HTML standard: write one it lists, or `data-colour` for your own data. *@
```

<!-- example view-refused -->
```sharphtml
@* app/Web/Link.sharphtml *@
<a href=@this.link>x</a>   @* compile error: An attribute that takes a link takes a `Url`, and `this.link` is `string`. *@

@code {
    public string link => "/x";
}
```

<!-- example view-refused -->
```sharphtml
@* app/Web/Script.sharphtml *@
<a href="javascript:x()">x</a>   @* compile error: `href` takes no `javascript:` URL, which runs script in the page: write a link to a page, as `href="/orders"`. *@
```

- **The structure is checked.** An element left unclosed, a closing tag that matches no open element and a void element written with a closing tag are compile errors.

<!-- example view-refused -->
```sharphtml
@* app/Web/List.sharphtml *@
<ul><li>one</ul>   @* compile error: `<li>` is not closed: write `</li>` before `</ul>`. *@
```

- **An `@on…` attribute is a compile error,** since the browser would run it and PHP# does not compile for the browser yet: `an event handler runs in the browser, which PHP# does not compile for yet (#2472)`.

<!-- example view-refused -->
```sharphtml
@* app/Web/Button.sharphtml *@
<button @onclick=@this.more>x</button>   @* compile error: an event handler runs in the browser, which PHP# does not compile for yet (#2472) *@
```

- **A response sends a view.** `HttpResponse.html(view, status)` builds the response, and `HttpResponseWriter.write` takes a `string` or a `Component`. Both send `content-type: text/html; charset=utf-8`.
- **Every error points at the line and the column of the `.sharphtml` file.**

## 34. `async`

Mark a method that waits for I/O `async`, and `await` it.

**A method that waits for I/O is written `async`.** `async` is a method modifier written before the return type, and the return type is what the method gives once it ran. A call of an `async` method has the type `Async<T>`, `T` its return type. The call runs nothing, so `Async<T>` is a value: a plan to run the method once. `await` runs it, waits until it ends and gives the `T`:

<!-- example async-method: members
private Http http = new FakeHttp([]);
-->
```csharp
import Sharp.Net.Http;
import Sharp.Net.HttpResponse;
import Sharp.Testing.FakeHttp;

public async HttpResponse fetch(string id)
{
    const response = await this.http.get("/users/" + id);   // runs now, and waits for the answer

    return response;
}

public async HttpResponse later(string id)
{
    const plan = this.fetch(id);                            // an Async<HttpResponse>: nothing has run
    const response = await plan;                            // runs now

    return response;
}
```

**An override or an implementation is `async` exactly when the member it replaces is,** since a call of an `async` member is an `Async<T>` and a call of the other is a `T`, so a caller of the base member would get the wrong type. Otherwise it is a compile error: "`ShopMailer.stop` is async, and `Mailer.stop`, which it implements, is not. Make both async, or neither." A member that implements a plain PHP method may be `async` either way, since PHP declares no `async`.

<!-- example async-override -->
```csharp
// app/Mailer.sharp
namespace App;

public interface Mailer
{
    void stop();
}
```

<!-- example async-override -->
```csharp
// app/ShopMailer.sharp
namespace App;

public class ShopMailer : Mailer
{
    public async void stop() { }      // compile error: `ShopMailer.stop` is async, and `Mailer.stop`, which it implements, is not. Make both async, or neither.
}
```

- **`await` runs its call to its end.** The request's thread sleeps while the call's I/O waits, as it sleeps inside any blocking call, and the call's I/O runs on threads apart from php-http's request threads. Calls awaited one after the other run one after the other.
- **`await` stands only in an `async` method.** A method that awaits and isn't `async` is a compile error that names the method and writes its declaration, and a lambda awaits when it is `async`.
- **An `Async<T>` runs once.** It is a compile error to await it twice where the compiler sees both awaits, and a `InvalidOperationException` at run time where it doesn't, as when an `Async` is passed to a method that awaits it after the first await ran it.
- **An `Async<T>` that nothing awaits, passes on or returns never runs,** so it is a compile error, as is a value of the type `Async<T>` where its `T` is needed: it stands for a missing `await`.
- **`--fix` writes the missing `await` and the missing `async`,** up a call chain, so a method that gives an `Async<T>` to its caller gets its caller declared `async` in the same run.
- **`Http.get` and `Http.send` are `async`,** keeping their names, parameters and results. `SystemHttp` sends through the engine's HTTP client, and `FakeHttp` answers at once.
- **`Clock.sleep` is `async`, and `Clock.timeout(limit, call)` gives `Result<T, TimedOut>`.** The call stops at its next `await` once `limit` passes, its `finally` blocks and `dispose()` run, an `await` in them runs to its end, and `timeout` returns `Err(TimedOut)` after that. A call that ends by the limit gives `Ok`. `SystemClock` waits on the engine's timer, and `FakeClock` waits for nothing: a `sleep` that passes the limit of a `timeout` moves the clock to the limit and stops the call there.
- **An `await` is refused where a caller can't wait,** each with the text that says what to write instead: in a constructor ("`Order`'s constructor awaits `this.db.query`. A constructor can't wait: load the value in an `async static Order load(…)` and pass it to the constructor."), and in a property's `get` or `set` ("`Order.total` awaits in its `get`. A property can't wait: make it the async method `total()`.").

<!-- example async-errors: members
private Http http = new FakeHttp([]);
-->
```csharp
import Sharp.Net.Http;
import Sharp.Testing.FakeHttp;

public string dashboard(string id)
{
    return (await this.http.get(id)).body.toText();   // compile error: `dashboard` awaits on line 3, so it's async. Declare it `public async string dashboard(string id)`.
}

public async void drop(string id)
{
    this.http.get(id);                                // compile error: `this.http.get(id)` is an Async<HttpResponse> that is never awaited, so it never runs. Write `await this.http.get(id)`.
}

public async string name()
{
    const label = "ada";

    return await label;                               // compile error: `label` is a string, not an Async, so there is nothing to await. Remove the `await`.
}
```

### Time limits

Await work inside a `try` in an `async` method, so its `finally` runs after the work ends.

<!-- example guide-time-limits -->
```csharp
public synchronized class Ledger
{
    private int open = 0;

    public async void record()
    {
        this.open = this.open + 1;
        try {
            await this.write();
        } finally {
            this.open = this.open - 1;
        }
    }

    private async void write() { }
}
```

**A sync method can't run async work inside a `try` whose `finally` would run first.** A call that gives a method which isn't `async` a function returning an `Async`, for a parameter the method calls inside a `try` that has a `finally`, is a compile error, since the `finally` would run before the work does. The error names the async wrapper that awaits the work inside the `try`.

<!-- example async-escapes-finally -->
```csharp
// app/Recorder.sharp
namespace App;

public synchronized class Recorder
{
    private bool inside = false;

    private TResult scoped<TResult>(Function<TResult()> work)
    {
        this.inside = true;
        try {
            return work();
        } finally {
            this.inside = false;
        }
    }

    private async void record() { this.inside = !this.inside; }

    public async void run()
    {
        await this.scoped(() => this.record());      // compile error: `scoped` returns its `TResult` from inside a `try` whose `finally` runs first, so this Async<void> would run after the `finally`. Await the work inside the `try` in an async method: `async TResult scoped<TResult>(Function<Async<TResult>()> work)`.
    }
}
```

<!-- example async-escapes-finally-awaited -->
```csharp
// app/Recorder.sharp
namespace App;

public synchronized class Recorder
{
    private bool inside = false;

    private async TResult scoped<TResult>(Function<Async<TResult>()> work)
    {
        this.inside = true;
        try {
            return await work();
        } finally {
            this.inside = false;
        }
    }

    private async void record() { this.inside = !this.inside; }

    public async void run()
    {
        await this.scoped(() => this.record());
    }
}
```

**When a program's time limit passes while it awaits a call,** the call stops at its `await`. Its `finally` blocks and its `dispose()` run, as for any other exit, and its `catch` blocks don't, so no code of the program answers the limit. An `await` in that cleanup runs to its end, and the request then ends with the time-limit error.

### `Async.parallel` and `synchronized`

Run calls at once with `Async.parallel(a, b)`, and mark a class `synchronized` when its `async` calls must not overlap.

<!-- example guide-parallel -->
```csharp
public synchronized class Counter
{
    private int count = 0;

    public async void add()
    {
        this.count = this.count + 1;
    }

    public async void addTwice()
    {
        await this.add();
        await this.add();
    }
}
```

**`Async.parallel(a, b, c)` runs the calls it is given at once,** each as a call chain of its own, and `await` gives a tuple of their results, each typed as its own call, as `await Async.parallel(this.profile(id), this.orders(id))` is `[Profile, List<Order>]`. A spread list of calls, `Async.parallel(...calls)`, gives the `List` of their results, in the calls' order. Calls written one by one beside a spread list are a compile error: "`Async.parallel` takes calls written one by one, or one spread list, not both. Write the list's calls into the same list, or await them in a second `Async.parallel`." `Async.parallelAtMost(n, ...calls)` runs at most `n` of the calls together and starts the next as one ends, and an `n` below 1 throws `ArgumentException`. When a call throws, the calls beside it stop at their next `await`, their `finally` blocks and `dispose()` run, their `catch` blocks don't, an `await` in that cleanup runs to its end, and `parallel` throws the error once the cleanup ends.

**A `synchronized` class runs its `async` calls one at a time.** Each call from outside the running call's chain waits until the running call ends, `await`s included. A call chain is one awaited call and everything it awaits in sequence, so a method calls another method of its own class at once, and each call `Async.parallel` starts begins a chain of its own. A call that waits for an object whose holder waits for the call, directly or through other calls, throws `DeadlockError`, which names the objects. State that async calls share lives in a `synchronized` class, and a class that keeps one object per key hands each key a small `synchronized` object of its own.

**Four rules keep a race from compiling.** Another call can run at each `await`, so after one:

- **A method changes only objects no other call reaches,** which are the objects its locals hold and no field reaches, and `synchronized` objects through their own methods. A method that changes `this.pages` after an `await` in a class that isn't `synchronized` is refused: "`fetchOnce` changes `this.pages` after an `await` on line 7, so another call can run in between. Declare `Crawl` synchronized." An object an awaited call returned from a field its object keeps it in is not the caller's own, and changing it is refused: "`user.rename(name)` changes the User `this.users.find` returned on line 2, and `CachedUsers.find` keeps it in `this.loaded`, so another call can hold the same User. Ask `find` for a copy, or return it `readonly`." A local that no field reaches is the caller's own, so loading, changing and saving an entity compiles.
- **A method that reads an object, awaits and then changes the same object is refused,** unless the whole sequence is one method of that object and the object is `synchronized`: "`sync` checks `this.index.has(x)` on line 3 and changes `this.index` with `put` on line 5, after an `await`. Another call can change it in between. Move the check and the change into one method of a synchronized `Index`."
- **A `synchronized` method can't pass calls of its own class to `Async.parallel`,** since they would begin chains that wait for the method to end: "`refresh` runs `this.load()` and `this.save()` of its own synchronized class in `Async.parallel`, so they would interleave inside it. Await them one after the other, or move them to another object."
- **A `synchronized` method can't return a plain object it keeps in a field.** It returns a struct, a collection, a `readonly` object (section 13), a `synchronized` object, or an object it doesn't keep: "`Inbox.latest` returns `this.draft`, a plain Message it keeps in a field, so callers could change it outside their turn. Return a struct or a copy, or make Message synchronized." An implementation of an `async` interface method that keeps what it returns is refused the same way.

## 35. Project shape

Start a project with `sharp new console` or `sharp new web`. It writes the folders and the `sharp.toml` every project has.

```sh
sharp new console
```

A project is a folder whose `sharp.toml` holds its settings. Its PHP# files sit in one shape, which `sharp new` writes, so any project reads like any other.

- **`sharp.toml` holds the project's settings.** `[workspace]` takes `name`, an optional `version` that is only recorded, `namespace`, the root namespace of `app/` written with dots as `Acme.Shop`, `exclude`, the paths the compile leaves out, and `requires-sharp`, the release or the range of releases the project builds with, which any other release refuses. It takes `description`, `license`, `repository` and `readme` too, which say what a library is to those who install it, as Composer's `description`, `license`, `support.source` and `readme` do, and a `composer.json` beside that writes one of them too is an error. `[server]` holds the settings `extra.sharp.server` held, and `[extension-hosts.<name>]` each extension host with its `enabled`, `file`, `environment`, `ini` and `request-timeout-ms`. `[container]` holds the image `sharp publish --container` builds: `repository`, `registry`, `tags`, `base-image`, `platforms`, `ports`, `user`, `env` and `labels`. The sources sit in `app/` and the tests in `tests/`, with no map: the namespace of `tests/` is `Tests`. A table or a key `sharp.toml` doesn't take is a compile error that names the tables or keys it takes.
- **`[tasks]` holds the project's tasks,** which `sharp task <name>` runs after the tasks each depends on, each once. A task is a command, a list of the tasks it runs, or a table of `cmd`, `depends-on`, `args`, `cwd`, `env`, `env-file`, `clean-env`, `inputs`, `outputs`, `description`, `cores` and `limit`. A command runs in the project's folder, or in `cwd` below it, under one shell on every platform, with the running `sharp` and then `vendor/bin` first on `PATH`, and `clean-env` keeps only the caller's login variables. Each of `args` is a name, or `{ arg = , default = , choices = }`, and `{{ name }}` in a command, an `env` value, a pattern or a dependency's `args` renders it, as do `{{ sharp.version }}`, `{{ sharp.manifest_path }}`, `{{ sharp.init_cwd }}` and `{{ sharp.platform }}`. Words after a task's arguments, or after `--`, go to its command unchanged. A task with `inputs` or `outputs` is skipped while its command, the files those patterns match, the lock files and the version of `sharp` are what they were at its last successful run. `sharp task` alone lists the tasks, leaving out each whose name begins with `_`. The first command that fails stops the run, and `sharp task` exits with its code. After the tasks ran, `sharp task` prints a table to standard error: for each task the work of all cores, the work of the slowest one, its waits and its time, which is the last two together, what the task takes on an idle computer. A wait is time in which nothing the task started could run, so time in line for a busy core counts nowhere. `cores`, 1 by default, is how many cores the task's work is meant for. `limit`, as `"500ms"`, `"30s"` or `"5m"`, ends a task whose time reaches it, with every program it started, and `sharp task` exits 1. A task without one has no limit. A task that depends on a name that is no task, tasks that depend on each other and a key a task doesn't take are compile errors.
- **Tasks that don't depend on each other run at once,** as many as the computer has cores, and after one fails no other starts. The table's whole then has the slowest core, waits and time of the longest chain of tasks that wait for each other. A task's `env-file` names a file of `NAME=value` lines by its path from the project's folder, read as `.env` is: it stands over the caller's variables, `env` stands over it, and a missing file fails the task. `[target.<platform>.tasks]` holds a platform's tasks, each of which stands in place of the task of its name there, the closer platform winning. `sharp task --watch <name>` runs the task, then again after each change to a file that it or a task it depends on matches with `inputs`, and ends a run still going first. When none of them has `inputs`, it is an error.
- **`include` splits a `sharp.toml` across files.** At the top of any `sharp.toml`, `include = ["config/tasks.toml"]` lists files by their path from it. A path inside an included file starts at the project's folder. A key set in two files is a compile error that names both: ``[tasks] seed is set in sharp.toml and in config/tasks.toml. Keep one.`` `sharp add package` and `sharp remove package` change the file that holds the table, and name it.

### Workspaces

List each project's folder under `[workspace] members` to give them one `sharp.lock`.

```text
[workspace]
name = "shop"
members = ["apps/*", "packages/*"]
```

- **`members` makes a folder the root of a workspace,** whose projects share one `sharp.lock`. `[workspace] members` takes folders and patterns with `*`. A named folder with no `sharp.toml` is an error, and a pattern skips it. The root holds no app: it takes `name`, `members`, `exclude`, `requires-sharp`, `[workspace.dependencies]`, `include`, `[tasks]`, `[target.<platform>.tasks]`, and `channels`, `channel-priority`, `exclude-newer`, `prerelease-mode`, `solve-strategy`, `[constraints]`, `[dependency-overrides]` and `[advisories]`, which are written at the root only and hold for every member. Any other key or table there is an error that says to write it in a member. A member has no `members`, and each member has its own `vendor/`.
- **A member takes from its root what the root holds for all.** `exclude` takes folders and patterns as `members` does, and a folder at or below one is no member. `"acme/http" = { workspace = true }` in any table of dependencies takes the entry of that name in the root's `[workspace.dependencies]`, where a `path` starts at the root. The root's `requires-sharp` holds for every member, and a member that writes its own beside it is an error.
- **`root` names a member's workspace,** as `root = "../.."` under `[workspace]`. A member without it finds the nearest folder above whose `members` lists it. With it, a root with no `sharp.toml` there, or whose `members` doesn't list the folder, is an error. `sharp new` in a workspace writes it.
- **`library = true`** under `[workspace]` says other projects use this one, so `unused-class` and `too-wide-member` don't run on its public API. A library may hold a `main`.
- **A command's project is the nearest folder, from the current one up, with a `sharp.toml` or a `composer.json`.** `sharp build`, `sharp test` and `sharp format` run every member at a workspace's root and this member inside one, and `sharp task` runs the tasks of the folder it is in. `-p <name>` with any of the four runs it in the project of the workspace with that `name`, or with that name after its `/`. `sharp restore` locks every member, and installs every member at the root, or this member and those it uses inside one. `sharp update` changes the whole lock. `sharp list package` and `sharp why` read the whole lock at the root and this member's packages inside one. Every other command is an error at the root, which names the members. A service whose `composer.json` lists its packages works as it does outside a workspace: `members` skips it, and the root's commands print its name.
- **`sharp build` ends by saying how long it takes on an idle computer,** in the table `sharp task` prints, on 8 cores. What only one thread does counts whole on the slowest core, and the rest is dealt over the 8, so the number is the same on every computer.

### Test runs

Run `sharp test`. It prints each test that fails, with its file and line.

```sh
sharp test
```

- **`sharp test` prints what failed, as it fails.** A failed test is a block: `failed OrdersTests.refundsOnce (20.0 ms of work, 5.1 s waiting)`, then its file, line and why it failed, with both values of a failed comparison, then `Printed:` with what the test printed. A passed test prints nothing, and the build prints what it reports alone. A test with arguments is one block, with its first failed case and the count of the others. The last 10 lines a test printed are kept, and each value is cut to 300 characters. `--output detailed` cuts nothing. The run ends with one line, which counts the failed tests, the passed ones and those that didn't run, and then the table `sharp task` prints, on 8 cores, with a line for `check` and one for `tests`.
- **Every test has 60 seconds on an idle computer,** or the seconds `--test-timeout` gives. Threads that work side by side count once, and time in line for a busy core counts nowhere. A test that takes longer is ended and fails, with the line it was on. A test that ends its process fails alone. The tests after either one run in a new process.
- **A program names its own steps** through `Sharp.Diagnostics.ActivitySource`: `using step = this.activities.startActivity("restore", limit: Duration.ofSeconds(3))`. When the program ends, it prints the table to standard error, where a step that starts inside another stands under it, also in a PHP# program it starts, steps of one name are one line, as `restore, 3 times`, and work in no step is the line `other`. A web app prints nothing for a request, and one table when it stops. A step whose time reaches its `limit` is ended by a `TimeoutException`, with all it started. `addWork` adds work another program counted.
- **A database server's own work counts.** A PostgreSQL or MySQL connection asks its server for its work and its time in line, where a step or a test starts and ends. The work counts as the step's or the test's, and time in line counts nowhere. In a web app, a step counts only the connections its own request borrowed. A step or a test that reaches its limit with a query running asks that query's numbers through a second connection, and is ended only if it is still past the limit. MySQL tells no processor time for a query that still runs, so such a query counts by the clock until it ends. A PostgreSQL login needs `GRANT pg_read_server_files` and `GRANT EXECUTE ON FUNCTION pg_read_file(text, bigint, bigint, boolean)`, unless the server is installed on this computer and runs as the same user. A MySQL login needs `SELECT` on `performance_schema`, and `UPDATE` to switch its numbers on, which `sharp run`, `sharp task` and `sharp test` do. Where a right is missing, the clock counts, and a line after the table says `by the clock` and names what ends it.
- **A test run stops after 20 failed tests,** or as many as `--maximum-failed-tests` gives. The tests that didn't run run the next time.
- **Stopping `sharp` stops what it started.** Ctrl+C's signal, a hangup, as closing a terminal sends, or `kill` ends `sharp watch` with the app and the build it runs, `sharp build --watch` with its build, and `sharp test`, `--watch` included, with its test processes and what runs in their process groups. A program a test starts through `Process` runs in a group of its own. `kill -9` ends `sharp` alone.

### Workspace locks and packages

Use a neighbor project of a workspace as a `path` package.

```text
[dependencies]
"acme/billing" = { path = "../billing" }
```

- **The one lock holds an environment for each member,** which covers the member and the neighbors it uses, since they run as one program. A version conflict inside one is an error that names both, and two environments never have to agree. `sharp restore` keeps each locked version that still fits, and gives a new package the version another member has, where it fits. `sharp update` looks for one version of each package for all members, and solves each member alone where there is none. `sharp restore` moves a member's own `sharp.lock` into the root's and says so, and an app's lock wins over its neighbor's. With `--locked` or `--frozen` it writes no lock.
- **A member uses a neighbor as a `path` package,** as `"acme/billing" = { path = "../billing" }`, and builds a read-only copy of it in its own `vendor/`, without the neighbor's `vendor/`, `.sharp/`, `tests/` and `.env`. Each build first copies the files that changed and deletes those the neighbor no longer has. A compile error names the neighbor's own file, and a trace at run time names the copy. Members that use each other in a circle are an error.

### Project dependencies

List packages under `[dependencies]` in `sharp.toml`, and the ones only tests take under `[feature.test.dependencies]`.

```text
[dependencies]
"ext-redis" = "*"
```

- **A `composer.json` beside a `sharp.toml` may list packages, and hold `autoload` and `extra`.** Laravel reads those two, and the compile takes nothing from either. A `name`, `version`, `type` or `autoload-dev` there is a compile error that names the `sharp.toml` table that replaced it, or none where none did, and every other Composer key passes. An `extra.sharp` there is a compile error too, since `[server]` and `[extension-hosts.<name>]` hold it.
- **`[dependencies]` lists the project's packages,** and `[feature.test.dependencies]` the ones only its tests take. An `ext-` entry, as `"ext-redis" = "*"`, asks for a PHP extension: the build loads it, and a project that asks for one PHP# doesn't hold is refused. An extension a package asks for loads the same way. A `path` folder inside the project is used where it is and holds plain PHP only. `vendor/` links a `path` folder the project names by a relative path through a relative link, as Composer does, so the link holds after the project is moved or copied. One outside the project is copied into `vendor/`, and a build copies it again when its files changed. An install of `laravel/framework` deletes `bootstrap/cache/config.php`, `packages.php` and `services.php`, as Laravel's script for Composer does, so Laravel writes them again from the packages installed.
- **`[dependency-overrides]` replaces what every package asks of a name,** the project's own tables included, with a range of versions, or with a `path`, `git` or `url` source written as in `[dependencies]`. A package nothing asks for is not installed for being overridden.
- **`[target.<platform>.dependencies]` lists a package for one platform,** and `[feature.<name>.target.<platform>.dependencies]` one that only a feature takes there. A platform is `linux-64`, `linux-aarch64` or `osx-arm64`, or `linux` or `osx` for every platform of the system, and any other name is an error that lists these. A platform takes `[dependencies]` with its own tables over it: the closer table wins a name two hold. `sharp.lock` holds the packages of every platform and says which platforms take each, so the same `sharp.toml` locks the same file on every machine, and each machine installs its own platform's. A lock that says so is `version: 2`. A package's own tables hold for the project that lists it, and `sharp publish --container` puts in each image the packages of that image's platform. `sharp add package <name> --platform linux-64` and `sharp remove package <name> --platform linux-64` write the table.
- **A `sharp.toml` project's plain PHP loads by the name each class declares.** The build's class map holds every class, interface, trait and enum of the plain PHP files in `app/` and `tests/`, so it loads whatever its folder is named, its letter case included, and a `composer.json` needs no `autoload` entry for it. Of two files that declare one name, the first in path order is loaded.

### New and moved projects

Run `sharp new` for a new project, and `sharp init` once to move a `composer.json` project.

```sh
sharp init
```

- **`sharp new web` and `sharp new console` write a `sharp.toml`,** and `sharp init` moves a `composer.json` project to one, once. A project with a `composer.json` and no `sharp.toml` builds as before until `sharp init` runs. In a project with a `sharp.toml`, `sharp format` moves a `mago.toml`'s settings into `sharp.toml`.
- **`sharp init` moves everything a build needs.** The name, the version, `app/`'s namespace and `extra.sharp` go to `[workspace]`, `[server]` and `[extension-hosts.<name>]`, and `type: library` to `library = true`. `require` and `require-dev`, `ext-` entries included, go to `[dependencies]` and `[feature.test.dependencies]`, and `sharp.lock` keeps each package at `composer.lock`'s version. A repository goes to `channels`, or to its package's `git`, `path` or `url`, and the pin of PHP# to `requires-sharp`, at the release that runs `init`. PHP# files outside `app/` and `tests/`, an extension host's too, move into `app/` as `sharp format` moves them. An autoload entry inside `app/` or `tests/` needs nothing, and one whose folder is gone or holds no class is left out. The `autoload`, `classmap`, `files` and excludes of any other top folder become a package of the project, a `composer.json` in that folder with a `path` entry. `init` names every other key it leaves out, then deletes `composer.json`, `composer.lock` and `vendor/`. A project that requires `laravel/framework` keeps a `composer.json` with `app/`'s `autoload` entry and `extra`, which only Laravel reads.

### `sharp show` and `sharp rename`

Run `sharp guide <topic>` to read how the language works, `sharp show <name>` for a declaration and its uses, and `sharp rename` to rename it.

```sh
sharp guide async
sharp show App.Shop.Order.total
```

- **`sharp guide` prints how a part of the language works,** from the version that is installed, with no network and no project. With no topic it lists each heading of this document as a topic, in lowercase with hyphens, each with its first sentence. `sharp guide <topic>` prints that heading's text and the names of its parts, without the markers of the examples, and each topic's page is 6,000 characters at most. An unknown topic names the nearest ones and exits 1. A failed build ends with one line that names the topics of its errors, as `To read how this works: sharp guide async`, the one with most errors first and three at most.
- **`sharp show <name>` says what a declaration is and every use of it,** from the last build's analysis and the files changed since, and writes nothing. The name is a full one, as `App.Shop.Order.total`, or any ending of it that names one thing: a class, a member, a function, a case or a namespace, of the project, a package or the standard library. A constructor is named after its class, and a class and its constructor are one answer. An extension member is named after the type it extends, as `List.map` and `string.trim`. A name that starts with `List`, `Map`, `Set`, `Iterable`, `string`, `int`, `float` or `bool` is PHP#'s own type, also with `Sharp.` before it, and the type prints its members alone. It prints the file and line, the comment and the signature, then each use in the project with its file, line and text, and past 50 uses their number, which `--uses` lists. After a method's uses it prints "Like it:" and up to 5 methods of the project that are like it, each with the share of the method it holds, its name, file and line. A method is like it when at least 71% of the method's code is found in it, and the names of parameters and locals don't count. With none like it, the part isn't there. A class prints its members, and a namespace its types. A method that overrides or implements another lists the uses of both, each with the type it was called through. A place that names a member on a value whose type is unknown, or writes the name in a file that doesn't parse, may use it, so it is listed apart. A name two declarations end in prints their full names, an unknown one prints the nearest names, and both exit 1.
- **`sharp show` names the tests of a declaration** under its signature, after "Its tests:": each `[Test]` method that calls it, or creates the class it is, and those calls are not among the uses. A declaration of the standard library also names the library's own tests of it, after the project's, each with its namespace, file and line. PHP#'s build records them, so no run reads their source. More than 10 print the first 10 and their number.
- **`sharp rename <name> <new name>` renames a declaration and every use of it.** The name is written as for `sharp show`, and `"Order.total(currency)"` names a parameter. It changes the declaration, each use, each override, a call that names a renamed parameter, and the file of a class named after it, and prints "Renamed App.Shop.Order.total to grandTotal: 23 uses in 9 files.". It makes the change in memory first and writes no file unless the result brings no new error and each use still names the declaration. It refuses a name the class, or one above or below it, already declares, a method another type asks for, whose name is renamed instead, a declaration of a package or the library, and a PHP# line, or a file that doesn't parse, that may use the declaration. Plain PHP on a value whose type is unknown is printed as left alone, and so is a name in a string. A renamed struct field or table property says which attribute keeps its stored name. `sharp move` makes the same check before it writes. Two edits at once take turns.
- **A use is in any file that can reach the declaration,** for `sharp show`, `sharp rename` and `sharp move`: the project's `app/` and `tests/`, and in a workspace the `app/` and `tests/` of each project that uses this one as a `path` package, directly or through another. A rename or a move changes them all. A test that declares a moved namespace takes the new one and stays in `tests/`.

### `sharp read`, `sharp search` and `sharp graph`

Run `sharp read <target>...` for whole files, `sharp search <pattern>...` for the lines that hold a pattern, and `sharp graph <symbol>...` for what surrounds a declaration.

```sh
sharp graph Checkout
sharp read Order app/Shop/Invoice.sharp
sharp search "charge\(" --read
```

- **`sharp read <target>...` prints each target's whole file, with its line numbers, once.** A target is a path, or a name as `sharp show` takes it, where a class stands before a member of the same name. A name two declarations end in prints their full names and exits 1, and the other targets are still read. Paths alone compile nothing. `--paths` prints each file's path alone, one per line, instead of the file.
- **`sharp search <pattern>...` prints each line of the project that holds one of the patterns,** as `app/Shop/Checkout.sharp:9: this.payments.charge(3);`, in the order of the paths. A pattern is a regular expression, or text as written when it is none. The files `.gitignore` names, hidden files, `vendor/` and, without `--include-tests`, `tests/` are not searched. `--files-only` prints the paths alone, and `--read` prints each `.sharp` file among them whole after them. With no line it exits 1.
- **`sharp graph <symbol>...` prints what surrounds each declaration,** then its whole file: the files that use it, the project's classes its file reaches in at most `--depth` steps, 1 unless given, each with the path of its file, the listeners of the events among them, each `on` method and each `[Listen]` method that takes the event, the tests that use it, one of those events or one of their listeners, and after `Nearest test:` the test file that shares the most folders with its own, counted below `app/` and `tests/`, and under it that file's test modules and the signature of its first `[Test]` method. A service a module binds reaches what the binding builds it from. `--no-entry` leaves the file out, and `--no-tests` the tests.

### The standard library, lone files and app folders

Import from `Sharp` with no package to install.

- **The standard library ships with `sharp`,** which reads it from beside itself, so a project installs no package to build or run: `sharp build` and `sharp run` compile `app/`, and `sharp test` compiles `tests/` too, with no map in a `sharp.toml` project and the folders `autoload` and `autoload-dev` list in a `composer.json` one, with no package installed and no `vendor/` folder. A copy of the library in `vendor/` is never read.
- **`sharp run <file.sharp> [arguments]` runs a lone file with no project around it,** when no `composer.json` or `sharp.toml` sits in the working folder or above it: the file builds as an implicit console project in `<cache folder>/run/<hash of its absolute path>`, a second run of an unchanged file builds nothing, and the program reads its arguments through `Environment.arguments()`. The file declares its own namespace and a class with a `main`, and a file with none of either is a compile error that names what to write. A first line `#!/usr/bin/env -S sharp run` makes `./file.sharp` run it.
- **A project's PHP# files are under `app/` or `tests/`.** `vendor/` is no part of the project. A file anywhere else is a compile error that names its place: ``src/Shop/Cart.sharp` is outside app/ and tests/. Move it to app/Shop/Cart.sharp.``
- **The app has one web entry, `app/Web.sharp`.** A class whose `main` takes an `HttpContext` anywhere else is a compile error: ``app/Admin/Web.sharp` is a second web entry. The app has one, app/Web.sharp.``
- **Migrations are the classes of `app/Migrations/`.** Each is named `M<yyyyMMddHHmmss>_<Name>`, the UTC time `sharp migrations add <Name>` writes, so the names sort in the order the migrations apply. A migration outside the folder is a compile error, ``database/M1_Users.sharp` is a migration outside app/Migrations/.``, and so is one with no timestamp, ``app/Migrations/Users.sharp` is a migration named Users. Name it M<yyyyMMddHHmmss>_Users, as sharp migrations add does.``
- **The compiler binds `List<Migration>` to those classes, in the order of their names,** in the app's module, `app/Module.sharp`, so `transient Migrations = Migrations;` there, beside the app's `Database`, takes the list as any service. A module that binds `List<Migration>` itself is a compile error: ``app/Module.sharp` binds List<Migration>. The migrations are the classes in app/Migrations/, in name order.``

<!-- example project-migration -->
```csharp
// app/Migrations/M20261213153000_CreateUsers.sharp
namespace App.Migrations;

import Sharp.Data.Migration;
import Sharp.Data.MigrationBuilder;

public class M20261213153000_CreateUsers : Migration
{
    public override string id => "M20261213153000_CreateUsers";

    public override void up(MigrationBuilder schema)
    {
        schema.sql("CREATE TABLE users (id INTEGER PRIMARY KEY)");
    }

    public override void down(MigrationBuilder schema)
    {
        schema.dropTable("users");
    }
}
```

## Undecided, in order

None. The standard library is specified with the library itself.
